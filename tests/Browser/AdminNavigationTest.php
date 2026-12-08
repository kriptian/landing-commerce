<?php

use App\Models\Store;
use App\Models\User;
use Laravel\Dusk\Browser;
use Spatie\Permission\Models\Permission;

test('admin navigation uses the visual module launcher on desktop and mobile', function () {
    $owner = User::factory()->create();
    $store = Store::create([
        'name' => 'Dusk Admin Store',
        'slug' => 'dusk-admin-store',
        'user_id' => $owner->id,
        'plan' => 'negociante',
    ]);
    $owner->update(['store_id' => $store->id]);
    $owner->givePermissionTo([
        Permission::findOrCreate('ver dashboard'),
        Permission::findOrCreate('ver inventario'),
        Permission::findOrCreate('editar inventario'),
        Permission::findOrCreate('crear productos'),
        Permission::findOrCreate('gestionar categorias'),
    ]);

    $this->browse(function (Browser $browser) use ($owner) {
        $browser->resize(1440, 900)
            ->loginAs($owner)
            ->visitRoute('dashboard')
            ->waitFor('@admin-mobile-trigger')
            ->assertVisible('@admin-mobile-trigger')
            ->click('@admin-mobile-trigger')
            ->waitFor('@admin-mobile-drawer')
            ->assertSee('¿Qué quieres gestionar?')
            ->assertSee('Catálogo')
            ->click('#admin-module-catalog')
            ->assertSee('Productos')
            ->assertSee('Categorias')
            ->assertDontSee('Usuarios y roles');

        $browser->script("document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))");

        $browser->waitUntilMissing('@admin-mobile-drawer')
            ->resize(390, 844)
            ->pause(250)
            ->assertVisible('@admin-mobile-trigger')
            ->click('@admin-mobile-trigger')
            ->waitFor('@admin-mobile-drawer')
            ->assertVisible('@admin-mobile-drawer')
            ->click('#admin-module-sales')
            ->assertSee('Punto de venta')
            ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth', true)
            ->script("document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))");

        $browser
            ->waitUntilMissing('@admin-mobile-drawer')
            ->resize(1440, 900)
            ->visitRoute('admin.inventory.index')
            ->waitFor('@inventory-entry')
            ->click('@inventory-entry')
            ->waitFor('#quick-search-input')
            ->assertFocused('#quick-search-input')
            ->assertSee('Busca por nombre, código de barras, SKU u opción.')
            ->assertDontSee('Confirma el artículo recibido antes de guardar.')
            ->visitRoute('admin.products.create')
            ->waitForText('Prepara tu producto para vender')
            ->assertSee('Revisa lo esencial')
            ->assertSee('Información principal')
            ->assertSee('Datos esenciales')
            ->resize(390, 844)
            ->pause(250)
            ->assertScript('document.documentElement.scrollWidth <= document.documentElement.clientWidth', true);
    });
});
