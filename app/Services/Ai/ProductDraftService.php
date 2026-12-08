<?php

namespace App\Services\Ai;

use App\Models\AiUsageEvent;
use App\Models\User;
use App\Services\Ai\Contracts\ProductDraftGenerator;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ProductDraftService
{
    public function __construct(
        private readonly ProductDraftGenerator $generator,
        private readonly AiUsageService $usage,
    ) {}

    /**
     * @param array<int, string> $categoryNames
     * @return array{draft: array<string, mixed>, usage: AiUsageEvent}
     */
    public function generate(User $user, ?UploadedFile $image, ?string $context, array $categoryNames, string $idempotencyKey): array
    {
        $credits = $image ? (int) config('ai.credits.features.product_draft_image', 3) : (int) config('ai.credits.features.product_draft_text', 1);
        $imageHash = $image ? hash_file('sha256', $image->getRealPath()) : null;
        $requestHash = hash('sha256', json_encode([$context, $categoryNames, $imageHash], JSON_UNESCAPED_UNICODE));
        $event = $this->usage->reserve($user, 'product_draft', $credits, $idempotencyKey, $requestHash);

        if ($event->status === 'succeeded' && is_array($event->response_payload)) {
            return ['draft' => $event->response_payload, 'usage' => $event];
        }
        if ($event->status === 'reserved' && ! $event->wasRecentlyCreated) {
            throw new RuntimeException('Esta solicitud todavía está siendo procesada.');
        }
        if ($event->status !== 'reserved') {
            throw new RuntimeException('Esta solicitud ya fue procesada. Inicia una nueva generación.');
        }

        try {
            $result = $this->generator->generate($image, $context, $categoryNames);
            $event = $this->usage->succeed($event, $result);

            return ['draft' => $result->draft, 'usage' => $event];
        } catch (\Throwable $exception) {
            $this->usage->fail($event, $exception);
            throw $exception;
        }
    }
}
