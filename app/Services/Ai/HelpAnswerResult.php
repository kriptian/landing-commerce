<?php

namespace App\Services\Ai;

final readonly class HelpAnswerResult
{
    /** @param array{answer: string, suggestions: array<int, string>, include_order_summary: bool, actions: array<int, array{action: string, label: string, status?: string}>} $answer */
    public function __construct(
        public array $answer,
        public int $inputTokens,
        public int $outputTokens,
        public int $totalTokens,
        public ?string $providerRequestId = null,
    ) {}
}
