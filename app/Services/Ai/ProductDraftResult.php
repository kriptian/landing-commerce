<?php

namespace App\Services\Ai;

final readonly class ProductDraftResult
{
    /** @param array<string, mixed> $draft */
    public function __construct(
        public array $draft,
        public int $inputTokens,
        public int $outputTokens,
        public int $totalTokens,
        public ?string $providerRequestId = null,
    ) {}
}
