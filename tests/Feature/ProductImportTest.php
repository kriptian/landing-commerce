<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

function productImportUser(string $slug = 'import-store'): User
{
    $user = User::factory()->create();
    $store = Store::create([
        'name' => $slug,
        'slug' => $slug,
        'user_id' => $user->id,
        'plan' => 'negociante',
    ]);
    $user->update(['store_id' => $store->id]);
    $user->givePermissionTo(Permission::findOrCreate('crear productos', 'web'));

    return $user->refresh();
}

it('previews a CSV with Spanish headings', function () {
    $user = productImportUser();
    $user->store->categories()->create(['name' => 'Camisetas']);
    $file = UploadedFile::fake()->createWithContent(
        'productos.csv',
        "nombre,precio,categoria,cantidad\nCamiseta azul,45000,Camisetas,8\n",
    );

    $this->actingAs($user)
        ->post(route('admin.products.import.preview'), ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('rows.0.name', 'Camiseta azul')
        ->assertJsonPath('rows.0.category', 'Camisetas');
});

it('downloads a comma separated template with a store category', function () {
    $user = productImportUser('template-store');
    $user->store->categories()->create(['name' => 'Camisetas']);

    $response = $this->actingAs($user)->get(route('admin.products.import.template'));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8')
        ->assertHeader('content-disposition', 'attachment; filename="plantilla-productos-ondi.csv"');
    expect($response->getContent())
        ->toContain('nombre,codigo_de_barras,precio,costo,categoria')
        ->toContain('Camisetas');
});

it('previews its own template with barcode and inventory ready to import', function () {
    $user = productImportUser('template-preview-store');
    $user->store->categories()->create(['name' => 'Camisetas']);
    $template = $this->actingAs($user)->get(route('admin.products.import.template'));
    $file = UploadedFile::fake()->createWithContent('plantilla.csv', $template->getContent());

    $this->actingAs($user)
        ->post(route('admin.products.import.preview'), ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('rows.0.barcode', '7701234567890')
        ->assertJsonPath('rows.0.track_inventory', true)
        ->assertJsonPath('rows.0.quantity', 12)
        ->assertJsonPath('rows.0.alert', 3);
});

it('imports validated simple products atomically for the current store', function () {
    $user = productImportUser('first-import-store');
    $category = $user->store->categories()->create(['name' => 'Camisetas']);
    $payload = [
        'idempotency_key' => (string) Str::uuid(),
        'rows' => [[
            'name' => 'Camiseta azul',
            'price' => 45000,
            'purchase_price' => 22000,
            'category' => 'Camisetas',
            'track_inventory' => true,
            'quantity' => 8,
            'specifications' => 'Algodón, Azul',
        ]],
    ];

    $this->actingAs($user)->post(route('admin.products.import.store'), $payload)->assertRedirect(route('admin.products.index'));
    $this->actingAs($user)->post(route('admin.products.import.store'), $payload)->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', [
        'store_id' => $user->store_id,
        'category_id' => $category->id,
        'name' => 'Camiseta azul',
        'quantity' => 8,
    ]);
    $this->assertDatabaseCount('products', 1);
});

it('normalizes numeric barcodes and Spanish inventory values', function () {
    $user = productImportUser('normalized-import-store');
    $user->store->categories()->create(['name' => 'Camisetas']);

    $this->actingAs($user)->post(route('admin.products.import.store'), [
        'idempotency_key' => (string) Str::uuid(),
        'rows' => [
            [
                'nombre' => 'Con inventario',
                'codigo_de_barras' => 7701234567890,
                'precio' => 45000,
                'categoria' => 'Camisetas',
                'controlar_inventario' => 'sí',
                'cantidad' => 12,
                'alerta' => 3,
            ],
            [
                'nombre' => 'Sin inventario',
                'codigo_de_barras' => '7.701234567891E+12',
                'precio' => 30000,
                'categoria' => 'Camisetas',
                'controlar_inventario' => 'no',
                'cantidad' => 99,
                'alerta' => 8,
            ],
        ],
    ])->assertRedirect(route('admin.products.index'));

    $this->assertDatabaseHas('products', [
        'store_id' => $user->store_id,
        'name' => 'Con inventario',
        'barcode' => '7701234567890',
        'track_inventory' => true,
        'quantity' => 12,
        'alert' => 3,
    ]);
    $this->assertDatabaseHas('products', [
        'store_id' => $user->store_id,
        'name' => 'Sin inventario',
        'barcode' => '7701234567891',
        'track_inventory' => false,
        'quantity' => 0,
        'alert' => null,
    ]);
});

it('rejects categories from another store without importing partial rows', function () {
    $user = productImportUser('tenant-one');
    $user->store->categories()->create(['name' => 'Propia']);
    $other = productImportUser('tenant-two');
    $other->store->categories()->create(['name' => 'Externa']);

    $this->actingAs($user)->post(route('admin.products.import.store'), [
        'idempotency_key' => (string) Str::uuid(),
        'rows' => [
            ['name' => 'Válido', 'price' => 100, 'category' => 'Propia'],
            ['name' => 'Inválido', 'price' => 200, 'category' => 'Externa'],
        ],
    ])->assertSessionHasErrors('rows.1.category');

    $this->assertDatabaseCount('products', 0);
});
