<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class GeminiResponseGuard
{
    public function ensureSuccessful(Response $response, string $feature, string $fallbackMessage): void
    {
        if ($response->successful()) {
            return;
        }

        Log::warning('Gemini API request failed.', [
            'feature' => $feature,
            'model' => (string) config('ai.gemini.model'),
            'http_status' => $response->status(),
            'provider_code' => $response->json('error.status'),
            'provider_message' => Str::limit((string) $response->json('error.message', ''), 500),
        ]);

        if ($response->status() === 429) {
            throw new RuntimeException('Ondi alcanzó su límite temporal. Intenta más tarde.');
        }

        throw new RuntimeException($fallbackMessage);
    }
}
