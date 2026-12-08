<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Str;

function productAiUser(bool $withPermission = true): User
{
    $user = User::factory()->create();
    $store = Store::create([
        'name' => 'AI Store',
        'slug' => 'ai-store-'.$user->id,
        'user_id' => $user->id,
        'plan' => 'negociante',
    ]);
    $user->update(['store_id' => $store->id]);
    $store->categories()->create(['name' => 'Camisetas']);

    if ($withPermission) {
        $user->givePermissionTo(Permission::findOrCreate('crear productos', 'web'));
    }

    return $user;
}

it('generates a reviewed product draft without creating a product', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    config()->set('ai.gemini.model', 'gemini-test');
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => [
                    'parts' => [[
                        'text' => json_encode([
                            'name' => 'Camiseta deportiva',
                            'short_description' => 'Prenda ligera para entrenamiento.',
                            'long_description' => 'Una camiseta cómoda para actividad física.',
                            'specifications' => ['Tela ligera', 'Color azul'],
                            'meta_keywords' => ['camiseta', 'deporte'],
                            'category_name' => 'Camisetas',
                        ]),
                    ]],
                ],
            ]],
            'usageMetadata' => [
                'promptTokenCount' => 120,
                'candidatesTokenCount' => 80,
                'totalTokenCount' => 200,
            ],
        ]),
    ]);
    $user = productAiUser();

    $this->actingAs($user)
        ->postJson(route('admin.products.ai-draft'), ['context' => 'Camiseta azul para hacer deporte', 'idempotency_key' => (string) Str::uuid()])
        ->assertOk()
        ->assertJsonPath('draft.name', 'Camiseta deportiva')
        ->assertJsonPath('draft.specifications', 'Tela ligera, Color azul')
        ->assertJsonPath('draft.category.name', 'Camisetas');

    $this->assertDatabaseCount('products', 0);
    $this->assertDatabaseHas('ai_usage_events', [
        'store_id' => $user->store_id,
        'status' => 'succeeded',
        'credits_charged' => 1,
        'input_tokens' => 120,
        'output_tokens' => 80,
    ]);
    Http::assertSent(function ($request) {
        $payload = $request->data();
        $serialized = json_encode($payload);

        return $request->hasHeader('x-goog-api-key', 'test-key')
            && str_contains($request->url(), '/models/gemini-test:generateContent')
            && data_get($payload, 'generationConfig.responseJsonSchema.type') === 'object'
            && data_get($payload, 'generationConfig.responseJsonSchema.properties.specifications.type') === 'array'
            && ! str_contains($serialized, 'purchase_price')
            && ! str_contains($serialized, 'stock');
    });
});

it('requires product creation permission for AI drafts', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake();
    $user = productAiUser(false);

    $this->actingAs($user)
        ->postJson(route('admin.products.ai-draft'), ['context' => 'A product', 'idempotency_key' => (string) Str::uuid()])
        ->assertForbidden();

    Http::assertNothingSent();
});

it('fails closed when Gemini is disabled', function () {
    config()->set('ai.enabled', false);
    config()->set('ai.gemini.api_key', null);
    Http::fake();
    $user = productAiUser();

    $this->actingAs($user)
        ->postJson(route('admin.products.ai-draft'), ['context' => 'A product', 'idempotency_key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'La asistencia con IA no está configurada.');

    Http::assertNothingSent();
});

it('rejects invalid files before contacting Gemini', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake();
    $user = productAiUser();

    $this->actingAs($user)
        ->post(route('admin.products.ai-draft'), [
            'image' => UploadedFile::fake()->create('payload.svg', 10, 'image/svg+xml'),
            'idempotency_key' => (string) Str::uuid(),
        ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('image');

    Http::assertNothingSent();
});

it('replays a successful idempotent request without consuming again', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    $key = (string) Str::uuid();
    Http::fake([
        '*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'name' => 'Producto único',
                'short_description' => '',
                'long_description' => '',
                'specifications' => [],
                'meta_keywords' => [],
                'category_name' => '',
            ])]]]]],
            'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5, 'totalTokenCount' => 15],
        ]),
    ]);
    $user = productAiUser();
    $payload = ['context' => 'Producto', 'idempotency_key' => $key];

    $this->actingAs($user)->postJson(route('admin.products.ai-draft'), $payload)->assertOk();
    $this->actingAs($user)->postJson(route('admin.products.ai-draft'), $payload)->assertOk();

    Http::assertSentCount(1);
    $this->assertDatabaseCount('ai_usage_events', 1);
    expect((int) $user->store->aiUsageEvents()->sum('credits_charged'))->toBe(1);
});

it('releases reserved credits when Gemini fails', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Log::spy();
    Http::fake(['*' => Http::response([
        'error' => ['status' => 'PERMISSION_DENIED', 'message' => 'Provider detail'],
    ], 403)]);
    $user = productAiUser();

    $this->actingAs($user)->postJson(route('admin.products.ai-draft'), [
        'context' => 'Producto',
        'idempotency_key' => (string) Str::uuid(),
    ])->assertUnprocessable();

    $this->assertDatabaseHas('ai_usage_events', [
        'store_id' => $user->store_id,
        'status' => 'failed',
        'credits_charged' => 0,
    ]);
    Log::shouldHaveReceived('warning')->once()->withArgs(function ($message, $context) {
        return $message === 'Gemini API request failed.'
            && $context['feature'] === 'product_draft'
            && $context['http_status'] === 403
            && $context['provider_code'] === 'PERMISSION_DENIED'
            && $context['provider_message'] === 'Provider detail'
            && ! array_key_exists('api_key', $context);
    });
});

it('blocks a store that has exhausted its monthly AI credits', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    config()->set('ai.credits.plans.negociante', 1);
    Http::fake([
        '*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => json_encode([
                'name' => 'Producto', 'short_description' => '', 'long_description' => '',
                'specifications' => [], 'meta_keywords' => [], 'category_name' => '',
            ])]]]]],
        ]),
    ]);
    $user = productAiUser();

    $this->actingAs($user)->postJson(route('admin.products.ai-draft'), [
        'context' => 'Primero', 'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()->assertJsonPath('usage.remaining', 0);

    $this->actingAs($user)->postJson(route('admin.products.ai-draft'), [
        'context' => 'Segundo', 'idempotency_key' => (string) Str::uuid(),
    ])->assertStatus(402);

    Http::assertSentCount(1);
});
