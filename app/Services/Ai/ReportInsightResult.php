<?php

namespace App\Services\Ai;

final readonly class ReportInsightResult
{
    /** @param array<string, mixed> $insight */
    public function __construct(
        public array $insight,
        public int $inputTokens,
        public int $outputTokens,
        public int $totalTokens,
        public ?string $providerRequestId = null,
    ) {}
}
