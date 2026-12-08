<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exceptions\AiQuotaExceededException;
use App\Services\Ai\AiUsageService;
use App\Services\Ai\ProductDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class ProductAiController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:crear productos');
    }

    public function store(Request $request, ProductDraftService $generator, AiUsageService $usage): JsonResponse
    {
        $validated = $request->validate([
            'image' => ['nullable', 'required_without:context', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=5000,max_height=5000'],
            'context' => ['nullable', 'required_without:image', 'string', 'max:2000'],
            'idempotency_key' => ['required', 'uuid'],
        ]);

        $store = $request->user()->store;
        abort_unless($store, 403);

        $categories = $store->categories()
            ->whereDoesntHave('children')
            ->orderBy('name')
            ->get(['id', 'name']);

        try {
            $generation = $generator->generate(
                $request->user(),
                $request->file('image'),
                $validated['context'] ?? null,
                $categories->pluck('name')->all(),
                $validated['idempotency_key'],
            );
            $draft = $generation['draft'];
        } catch (AiQuotaExceededException $exception) {
            return response()->json(['message' => $exception->getMessage()], 402);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'No pudimos contactar el servicio de IA. Intenta nuevamente.'], 503);
        }

        $category = $categories->first(fn ($candidate) => mb_strtolower(trim($candidate->name)) === mb_strtolower(trim($draft['category_name'])));

        return response()->json([
            'draft' => [
                ...$draft,
                'specifications' => implode(', ', $draft['specifications']),
                'meta_keywords' => implode(', ', $draft['meta_keywords']),
                'category' => $category ? $category->only(['id', 'name']) : null,
            ],
            'usage' => $usage->summary($store),
            'credits_charged' => $generation['usage']->credits_charged,
        ]);
    }
}
