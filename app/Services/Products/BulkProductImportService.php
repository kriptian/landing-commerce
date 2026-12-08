<?php

namespace App\Services\Products;

use App\Models\ProductImport;
use App\Models\Store;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkProductImportService
{
    /** @param array<int, array<string, mixed>> $rows */
    public function import(Store $store, User $user, array $rows, string $idempotencyKey): int
    {
        $requestHash = hash('sha256', json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));

        try {
            return Cache::lock('product-import-store-'.$store->id, 300)->block(10, function () use ($store, $user, $rows, $idempotencyKey, $requestHash) {
                return DB::transaction(function () use ($store, $user, $rows, $idempotencyKey, $requestHash) {
                    $existing = ProductImport::query()->where('store_id', $store->id)->where('idempotency_key', $idempotencyKey)->first();
                    if ($existing) {
                        if (! hash_equals($existing->request_hash, $requestHash)) {
                            throw ValidationException::withMessages(['idempotency_key' => 'Esta importación pertenece a datos diferentes.']);
                        }

                        return $existing->products_count;
                    }

                    $categories = $store->categories()
                        ->whereDoesntHave('children')
                        ->get()
                        ->keyBy(fn ($category) => mb_strtolower(trim($category->name)));
                    $errors = [];
                    foreach ($rows as $index => $row) {
                        if (! $categories->has(mb_strtolower(trim((string) ($row['category'] ?? ''))))) {
                            $errors["rows.{$index}.category"] = ['La categoría debe existir y no puede contener subcategorías.'];
                        }
                    }
                    if ($errors !== []) {
                        throw ValidationException::withMessages($errors);
                    }

                    $batch = ProductImport::create([
                        'store_id' => $store->id,
                        'user_id' => $user->id,
                        'idempotency_key' => $idempotencyKey,
                        'request_hash' => $requestHash,
                        'status' => 'processing',
                    ]);

                    foreach ($rows as $row) {
                        $trackInventory = (bool) ($row['track_inventory'] ?? true);
                        $specifications = collect(explode(',', (string) ($row['specifications'] ?? '')))
                            ->map(fn ($value) => trim($value))
                            ->filter()
                            ->values();

                        $store->products()->create([
                            'name' => trim($row['name']),
                            'barcode' => filled($row['barcode'] ?? null) ? trim((string) $row['barcode']) : null,
                            'price' => $row['price'],
                            'purchase_price' => $row['purchase_price'] ?? null,
                            'track_inventory' => $trackInventory,
                            'quantity' => $trackInventory ? (int) ($row['quantity'] ?? 0) : 0,
                            'alert' => $trackInventory && filled($row['alert'] ?? null) ? (int) $row['alert'] : null,
                            'category_id' => $categories[mb_strtolower(trim($row['category']))]->id,
                            'short_description' => $row['short_description'] ?? null,
                            'long_description' => $row['long_description'] ?? null,
                            'specifications' => $specifications->isEmpty() ? null : $specifications->toJson(),
                            'meta_keywords' => $row['meta_keywords'] ?? null,
                            'is_active' => true,
                        ]);
                    }

                    $batch->update(['status' => 'completed', 'products_count' => count($rows)]);

                    return count($rows);
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['rows' => 'Ya hay una importación en proceso para esta tienda. Intenta nuevamente en unos minutos.']);
        }
    }
}
