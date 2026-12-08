<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AiUsageService;
use App\Services\Ai\GeminiHelpAssistantService;
use App\Services\Ai\OndiContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class OndiHelpController extends Controller
{
    public function store(Request $request, AiUsageService $usage, GeminiHelpAssistantService $assistant, OndiContextService $contextService): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
            'page' => ['nullable', 'string', 'max:150'],
            'idempotency_key' => ['required', 'uuid'],
            'history' => ['nullable', 'array', 'max:6'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:1000'],
        ]);
        $user = $request->user();
        abort_unless($user?->store, 403);
        $history = $validated['history'] ?? [];
        $page = $validated['page'] ?? '/admin';
        $context = $contextService->for($user);
        $requestHash = hash('sha256', json_encode([$validated['question'], $page, $history], JSON_UNESCAPED_UNICODE));

        try {
            $event = $usage->reserve($user, 'ondi_help', 0, $validated['idempotency_key'], $requestHash);
            $ownsReservation = $event->wasRecentlyCreated;
            if ($event->status === 'succeeded' && is_array($event->response_payload)) {
                return response()->json($event->response_payload);
            }
            if (! $ownsReservation) {
                throw new RuntimeException('Ondi todavía está preparando esta respuesta.');
            }

            $result = $assistant->answer($validated['question'], $page, $history, $context);
            $answer = $result->answer;
            if (($answer['include_order_summary'] ?? false) && $context['order_summary']) {
                $answer['order_summary'] = $context['order_summary'];
            }
            unset($answer['include_order_summary']);
            $usage->complete($event, $answer, $result->inputTokens, $result->outputTokens, $result->totalTokens, $result->providerRequestId);

            return response()->json($answer);
        } catch (RuntimeException $exception) {
            if (($ownsReservation ?? false) && isset($event)) {
                $usage->fail($event, $exception);
            }

            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            if (($ownsReservation ?? false) && isset($event)) {
                $usage->fail($event, $exception);
            }
            report($exception);

            return response()->json(['message' => 'Ondi no pudo responder en este momento.'], 503);
        }
    }
}
