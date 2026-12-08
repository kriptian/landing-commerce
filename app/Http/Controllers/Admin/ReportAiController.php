<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiQuotaExceededException;
use App\Http\Controllers\Controller;
use App\Services\Ai\AiUsageService;
use App\Services\Ai\GeminiReportInsightService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ReportAiController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:ver reportes');
    }

    public function store(Request $request, AiUsageService $usage, GeminiReportInsightService $generator): JsonResponse
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'idempotency_key' => ['required', 'uuid'],
        ]);
        $timezone = config('app.timezone', 'America/Bogota');
        $start = Carbon::parse($validated['start_date'], $timezone)->startOfDay();
        $end = Carbon::parse($validated['end_date'], $timezone)->endOfDay();
        abort_if($start->diffInDays($end) > 366, 422, 'El análisis admite periodos de máximo un año.');

        $user = $request->user();
        $store = $user->store;

        try {
            $requestHash = hash('sha256', $start->toDateString().'|'.$end->toDateString());
            $event = $usage->reserve($user, 'report_insight', (int) config('ai.credits.features.report_insight', 5), $validated['idempotency_key'], $requestHash);
            $ownsReservation = $event->wasRecentlyCreated;
            if ($event->status === 'succeeded' && is_array($event->response_payload)) {
                return response()->json(['insight' => $event->response_payload, 'usage' => $usage->summary($store), 'credits_charged' => $event->credits_charged]);
            }
            if (! $event->wasRecentlyCreated) {
                throw new RuntimeException('Este análisis ya está siendo procesado o terminó con error.');
            }

            $endExclusive = $end->copy()->addSecond();
            $orders = $store->orders()->where('created_at', '>=', $start)->where('created_at', '<', $endExclusive);
            $physical = $store->physicalSales()->where('created_at', '>=', $start)->where('created_at', '<', $endExclusive);
            $expenses = $store->expenses()->whereBetween('expense_date', [$start, $end]);
            $metrics = [
                'period' => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
                'currency' => 'COP',
                'digital_sales' => ['orders' => (clone $orders)->count(), 'revenue' => (float) (clone $orders)->sum('total_price')],
                'physical_sales' => ['sales' => (clone $physical)->count(), 'revenue' => (float) (clone $physical)->sum('total')],
                'expenses' => ['count' => (clone $expenses)->count(), 'total' => (float) (clone $expenses)->sum('amount')],
                'order_statuses' => (clone $orders)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
                'low_stock_products' => $store->products()->where('track_inventory', true)->whereColumn('quantity', '<=', 'alert')->count(),
            ];
            $result = $generator->generate($metrics);
            $event = $usage->complete($event, $result->insight, $result->inputTokens, $result->outputTokens, $result->totalTokens, $result->providerRequestId);

            return response()->json(['insight' => $result->insight, 'usage' => $usage->summary($store), 'credits_charged' => $event->credits_charged]);
        } catch (AiQuotaExceededException $exception) {
            return response()->json(['message' => $exception->getMessage()], 402);
        } catch (RuntimeException $exception) {
            if (($ownsReservation ?? false) && isset($event)) $usage->fail($event, $exception);

            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            if (($ownsReservation ?? false) && isset($event)) $usage->fail($event, $exception);
            report($exception);

            return response()->json(['message' => 'No pudimos analizar el reporte. Intenta nuevamente.'], 503);
        }
    }
}
