<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiReportInsightService
{
    public function __construct(private readonly GeminiResponseGuard $responseGuard) {}

    /** @param array<string, mixed> $metrics */
    public function generate(array $metrics): ReportInsightResult
    {
        $configuration = config('ai.gemini');
        $apiKey = (string) ($configuration['api_key'] ?? '');
        if (! config('ai.enabled') || $apiKey === '') {
            throw new RuntimeException('La asistencia con IA no está configurada.');
        }

        $endpoint = rtrim((string) $configuration['endpoint'], '/');
        $model = rawurlencode((string) $configuration['model']);
        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout((int) $configuration['timeout'])
            ->retry(3, 500, fn ($exception) => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && in_array($exception->response->status(), [429, 500, 502, 503, 504], true)), false)
            ->post("{$endpoint}/models/{$model}:generateContent", [
                'contents' => [['role' => 'user', 'parts' => [['text' => $this->prompt($metrics)]]]],
                'generationConfig' => [
                    'temperature' => 0.2,
                    'maxOutputTokens' => 1000,
                    'responseMimeType' => 'application/json',
                    'responseJsonSchema' => [
                        'type' => 'object',
                        'required' => ['summary', 'alerts', 'opportunities', 'recommendations'],
                        'properties' => [
                            'summary' => ['type' => 'string'],
                            'alerts' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'opportunities' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'recommendations' => ['type' => 'array', 'items' => ['type' => 'string']],
                        ],
                    ],
                ],
            ]);

        $this->responseGuard->ensureSuccessful($response, 'report_insight', 'Ondi no pudo analizar el reporte en este momento.');

        $text = $response->json('candidates.0.content.parts.0.text');
        $insight = is_string($text) ? json_decode($text, true) : null;
        if (! is_array($insight)) {
            throw new RuntimeException('Ondi devolvió un análisis que no se pudo validar.');
        }

        $clean = fn ($value, int $limit = 600) => mb_substr(trim(strip_tags(is_string($value) ? $value : '')), 0, $limit);
        $cleanList = fn ($value) => collect(is_array($value) ? $value : [])->map(fn ($item) => $clean($item, 300))->filter()->take(5)->values()->all();
        $input = (int) $response->json('usageMetadata.promptTokenCount', 0);
        $output = (int) $response->json('usageMetadata.candidatesTokenCount', 0);

        return new ReportInsightResult([
            'summary' => $clean($insight['summary'] ?? ''),
            'alerts' => $cleanList($insight['alerts'] ?? []),
            'opportunities' => $cleanList($insight['opportunities'] ?? []),
            'recommendations' => $cleanList($insight['recommendations'] ?? []),
        ], $input, $output, (int) $response->json('usageMetadata.totalTokenCount', $input + $output), $response->header('x-request-id'));
    }

    /** @param array<string, mixed> $metrics */
    private function prompt(array $metrics): string
    {
        $json = json_encode($metrics, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return "Actúa como analista de un pequeño comercio colombiano. Analiza solo estas métricas agregadas, sin inferir personas ni datos que no estén presentes. Responde en español claro con hallazgos sustentados en cifras. Si faltan datos, dilo. Devuelve exclusivamente el JSON solicitado. Métricas: {$json}";
    }
}
