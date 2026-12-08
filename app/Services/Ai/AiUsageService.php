<?php

namespace App\Services\Ai;

use App\Exceptions\AiQuotaExceededException;
use App\Models\AiUsageEvent;
use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AiUsageService
{
    public function reserve(User $user, string $feature, int $credits, string $idempotencyKey, string $requestHash): AiUsageEvent
    {
        return Cache::lock('ai-quota-store-'.$user->store_id, 15)->block(5, function () use ($user, $feature, $credits, $idempotencyKey, $requestHash) {
            return DB::transaction(function () use ($user, $feature, $credits, $idempotencyKey, $requestHash) {
                $store = Store::query()->lockForUpdate()->findOrFail($user->store_id);
                AiUsageEvent::query()
                    ->where('store_id', $store->id)
                    ->where('status', 'reserved')
                    ->where('created_at', '<', now()->subMinutes(10))
                    ->update(['status' => 'failed', 'error_code' => 'reservation_expired', 'completed_at' => now()]);
                $existing = AiUsageEvent::query()
                    ->where('store_id', $store->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    if ($existing->feature !== $feature) {
                        throw new RuntimeException('La clave de idempotencia ya fue utilizada para otra operación.');
                    }
                    if (! hash_equals($existing->request_hash, $requestHash)) {
                        throw new RuntimeException('La clave de idempotencia pertenece a una solicitud diferente.');
                    }

                    return $existing;
                }

                [$periodStart, $periodEnd] = $this->period();
                $limit = $this->limitFor($store);
                $reserved = (int) AiUsageEvent::query()
                    ->where('store_id', $store->id)
                    ->where('period_start', $periodStart)
                    ->where('status', 'reserved')
                    ->sum('credits_reserved');
                $charged = (int) AiUsageEvent::query()
                    ->where('store_id', $store->id)
                    ->where('period_start', $periodStart)
                    ->where('status', 'succeeded')
                    ->sum('credits_charged');
                $used = $reserved + $charged;

                if ($credits > $limit - $used) {
                    throw new AiQuotaExceededException('No tienes créditos de IA suficientes para esta operación.');
                }

                return AiUsageEvent::create([
                    'store_id' => $store->id,
                    'user_id' => $user->id,
                    'feature' => $feature,
                    'provider' => (string) config('ai.provider'),
                    'model' => (string) config('ai.gemini.model'),
                    'status' => 'reserved',
                    'idempotency_key' => $idempotencyKey,
                    'request_hash' => $requestHash,
                    'credits_reserved' => $credits,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                ]);
            });
        });
    }

    public function succeed(AiUsageEvent $event, ProductDraftResult $result): AiUsageEvent
    {
        return $this->complete($event, $result->draft, $result->inputTokens, $result->outputTokens, $result->totalTokens, $result->providerRequestId);
    }

    /** @param array<string, mixed> $payload */
    public function complete(AiUsageEvent $event, array $payload, int $inputTokens, int $outputTokens, int $totalTokens, ?string $providerRequestId = null): AiUsageEvent
    {
        $inputRate = (int) config('ai.costs.input_micros_per_million_tokens', 0);
        $outputRate = (int) config('ai.costs.output_micros_per_million_tokens', 0);
        $cost = (int) ceil(($inputTokens * $inputRate + $outputTokens * $outputRate) / 1_000_000);

        $updated = AiUsageEvent::query()->whereKey($event->id)->where('status', 'reserved')->update([
            'status' => 'succeeded',
            'credits_charged' => $event->credits_reserved,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $totalTokens,
            'estimated_cost_micros' => $cost,
            'provider_request_id' => $providerRequestId,
            'response_payload' => $payload,
            'completed_at' => now(),
        ]);
        if ($updated !== 1) {
            throw new RuntimeException('La reserva de créditos ya no está disponible.');
        }

        return $event->refresh();
    }

    public function fail(AiUsageEvent $event, \Throwable $exception): void
    {
        AiUsageEvent::query()->whereKey($event->id)->where('status', 'reserved')->update([
            'status' => 'failed',
            'error_code' => class_basename($exception),
            'completed_at' => now(),
        ]);
    }

    /** @return array{limit: int, used: int, remaining: int, period_end: string} */
    public function summary(Store $store): array
    {
        [$periodStart, $periodEnd] = $this->period();
        $limit = $this->limitFor($store);
        $used = (int) AiUsageEvent::query()
            ->where('store_id', $store->id)
            ->where('period_start', $periodStart)
            ->where('status', 'succeeded')
            ->sum('credits_charged');

        return [
            'limit' => $limit,
            'used' => $used,
            'remaining' => max(0, $limit - $used),
            'period_end' => $periodEnd->toIso8601String(),
        ];
    }

    private function limitFor(Store $store): int
    {
        return (int) config('ai.credits.plans.'.$store->plan, 0);
    }

    /** @return array{0: \Illuminate\Support\Carbon, 1: \Illuminate\Support\Carbon} */
    private function period(): array
    {
        return [now()->startOfMonth(), now()->endOfMonth()];
    }
}
