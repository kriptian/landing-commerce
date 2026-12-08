<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

function ondiHelpUser(): User
{
    $user = User::factory()->create([
        'name' => 'Dato privado',
        'email_verified_at' => now(),
    ]);
    $store = Store::create([
        'name' => 'Tienda privada '.Str::lower(Str::random(10)),
        'user_id' => $user->id,
        'plan' => 'emprendedor',
    ]);
    $user->update(['store_id' => $store->id]);

    return $user->refresh();
}

it('answers application help as Ondi and meters tokens without charging credits', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake(['*' => Http::response([
        'candidates' => [['content' => ['parts' => [['text' => json_encode([
            'answer' => "1. Abre Productos.\n2. Selecciona Nuevo producto.",
            'suggestions' => ['¿Cómo agrego una categoría?'],
            'include_order_summary' => false,
            'actions' => [],
        ])]]]]],
        'usageMetadata' => ['promptTokenCount' => 90, 'candidatesTokenCount' => 30, 'totalTokenCount' => 120],
    ])]);
    $user = ondiHelpUser();
    $key = (string) Str::uuid();
    $payload = [
        'question' => '¿Cómo creo un producto?',
        'page' => '/admin/products',
        'history' => [],
        'idempotency_key' => $key,
    ];

    $this->actingAs($user)->postJson(route('admin.ondi.help'), $payload)
        ->assertOk()
        ->assertJsonPath('answer', "1. Abre Productos.\n2. Selecciona Nuevo producto.")
        ->assertJsonPath('suggestions.0', '¿Cómo agrego una categoría?');
    $this->actingAs($user)->postJson(route('admin.ondi.help'), $payload)->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(function ($request) {
        $data = $request->data();
        $serialized = json_encode($data);

        return data_get($data, 'generationConfig.responseJsonSchema.type') === 'object'
            && str_contains(data_get($data, 'systemInstruction.parts.0.text'), 'Eres Ondi')
            && ! str_contains($serialized, 'Tienda privada')
            && ! str_contains($serialized, 'Dato privado');
    });
    $this->assertDatabaseHas('ai_usage_events', [
        'store_id' => $user->store_id,
        'feature' => 'ondi_help',
        'status' => 'succeeded',
        'credits_charged' => 0,
        'total_tokens' => 120,
    ]);
});

it('summarizes only authorized store orders and returns safe navigation actions', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake(['*' => Http::response([
        'candidates' => [['content' => ['parts' => [['text' => json_encode([
            'answer' => 'Tienes 3 pedidos pendientes y 1 entregado.',
            'suggestions' => [],
            'include_order_summary' => true,
            'actions' => [
                ['action' => 'orders.index', 'label' => 'Ir a pedidos', 'status' => 'recibido', 'url' => 'javascript:alert(1)'],
                ['action' => 'unknown.external', 'label' => 'Sitio externo', 'url' => 'https://example.com'],
            ],
        ])]]]]],
        'usageMetadata' => ['totalTokenCount' => 50],
    ])]);
    $user = ondiHelpUser();
    $user->store->update(['plan' => 'negociante']);
    $user->givePermissionTo(Permission::findOrCreate('ver ordenes', 'web'));
    foreach (['recibido', 'en_preparacion', 'despachado', 'entregado'] as $status) {
        $user->store->orders()->create([
            'customer_name' => 'Cliente secreto',
            'customer_phone' => '3000000000',
            'customer_email' => 'secret@example.com',
            'customer_address' => 'Dirección privada',
            'total_price' => 100,
            'status' => $status,
        ]);
    }
    $other = ondiHelpUser();
    $other->store->orders()->create([
        'customer_name' => 'Otro cliente',
        'customer_phone' => '3111111111',
        'customer_email' => 'other@example.com',
        'customer_address' => 'Otra dirección',
        'total_price' => 200,
        'status' => 'recibido',
    ]);

    $this->actingAs($user)->postJson(route('admin.ondi.help'), [
        'question' => 'Resume mis pedidos pendientes y entregados',
        'page' => '/admin/products',
        'history' => [],
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()
        ->assertJsonPath('order_summary.total', 4)
        ->assertJsonPath('order_summary.pending', 3)
        ->assertJsonPath('order_summary.statuses.entregado', 1)
        ->assertJsonPath('actions.0.action', 'orders.index')
        ->assertJsonPath('actions.0.status', 'recibido')
        ->assertJsonMissing(['url' => 'javascript:alert(1)'])
        ->assertJsonMissing(['action' => 'unknown.external']);

    Http::assertSent(function ($request) {
        $serialized = (string) data_get($request->data(), 'contents.0.parts.0.text');

        return str_contains($serialized, '"pending":3')
            && ! str_contains($serialized, 'Cliente secreto')
            && ! str_contains($serialized, 'secret@example.com')
            && ! str_contains($serialized, 'Otro cliente');
    });
});

it('does not expose order context or actions without order access', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake(['*' => Http::response([
        'candidates' => [['content' => ['parts' => [['text' => json_encode([
            'answer' => 'No tengo acceso a esos datos.',
            'suggestions' => [],
            'include_order_summary' => true,
            'actions' => [['action' => 'orders.index', 'label' => 'Ir a pedidos']],
        ])]]]]],
    ])]);
    $user = ondiHelpUser();

    $this->actingAs($user)->postJson(route('admin.ondi.help'), [
        'question' => '¿Cuántos pedidos tengo?',
        'page' => '/admin',
        'history' => [],
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()
        ->assertJsonMissingPath('order_summary')
        ->assertJsonCount(0, 'actions');
});

it('requires authentication to ask Ondi', function () {
    $this->postJson(route('admin.ondi.help'), [
        'question' => '¿Cómo creo un producto?',
        'page' => '/admin/products',
        'history' => [],
        'idempotency_key' => (string) Str::uuid(),
    ])->assertUnauthorized();
});
