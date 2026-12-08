<?php

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

it('generates a report insight from aggregate metrics and meters its usage', function () {
    config()->set('ai.enabled', true);
    config()->set('ai.gemini.api_key', 'test-key');
    Http::fake(['*' => Http::response([
        'candidates' => [['content' => ['parts' => [['text' => json_encode([
            'summary' => 'No hubo ventas en el periodo.',
            'alerts' => ['No hay actividad registrada.'],
            'opportunities' => ['Revisar la captación de clientes.'],
            'recommendations' => ['Publicar el catálogo.'],
        ])]]]]],
        'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 50, 'totalTokenCount' => 150],
    ])]);
    $user = User::factory()->create(['name' => 'Nombre privado']);
    $store = Store::create(['name' => 'Report Store', 'user_id' => $user->id, 'plan' => 'negociante']);
    $user->update(['store_id' => $store->id]);
    $user->givePermissionTo(Permission::findOrCreate('ver reportes', 'web'));

    $this->actingAs($user)->postJson(route('admin.reports.ai-insight'), [
        'start_date' => now()->subDays(7)->toDateString(),
        'end_date' => now()->toDateString(),
        'idempotency_key' => (string) Str::uuid(),
    ])->assertOk()
        ->assertJsonPath('insight.summary', 'No hubo ventas en el periodo.')
        ->assertJsonPath('credits_charged', 5);

    $this->assertDatabaseHas('ai_usage_events', [
        'store_id' => $store->id,
        'feature' => 'report_insight',
        'status' => 'succeeded',
        'credits_charged' => 5,
        'total_tokens' => 150,
    ]);
    Http::assertSent(fn ($request) => ! str_contains(json_encode($request->data()), 'Nombre privado'));
});
