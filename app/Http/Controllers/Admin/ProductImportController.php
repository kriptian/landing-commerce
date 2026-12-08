<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\ProductRowsImport;
use App\Services\Ai\AiUsageService;
use App\Services\Products\BulkProductImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ProductImportController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:crear productos');
    }

    public function index(Request $request, AiUsageService $usage): Response
    {
        return Inertia::render('Products/Import', [
            'categories' => $request->user()->store->categories()
                ->whereDoesntHave('children')
                ->orderBy('name')
                ->pluck('name'),
            'aiEnabled' => config('ai.enabled') && filled(config('ai.gemini.api_key')),
            'aiUsage' => $usage->summary($request->user()->store),
        ]);
    }

    public function template(Request $request): HttpResponse
    {
        $category = $request->user()->store->categories()
            ->whereDoesntHave('children')
            ->orderBy('name')
            ->value('name') ?? 'Nombre exacto de una categoría';
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, [
            'nombre', 'codigo_de_barras', 'precio', 'costo', 'categoria', 'controlar_inventario',
            'cantidad', 'alerta', 'descripcion_corta', 'descripcion_larga', 'especificaciones', 'palabras_clave',
        ]);
        fputcsv($stream, [
            'Camiseta deportiva', '7701234567890', '45000', '22000', $category, 'si', '12', '3',
            'Camiseta liviana para uso diario', 'Tela fresca y cómoda, ideal para actividades deportivas.',
            'Material: Poliéster, Color: Azul', 'camiseta, deporte, ropa',
        ]);
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return response("\xEF\xBB\xBF".$csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="plantilla-productos-ondi.csv"',
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:5120'],
        ]);
        $import = new ProductRowsImport;
        try {
            Excel::import($import, $validated['file']);
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['file' => 'No pudimos leer el archivo. Verifica que no esté dañado.']);
        }

        $rows = collect($import->rows)
            ->filter(fn ($row) => collect($row)->filter(fn ($value) => filled($value))->isNotEmpty())
            ->take(500)
            ->map(fn ($row) => $this->normalizeRow($row))
            ->values();

        if ($rows->isEmpty()) {
            return response()->json(['message' => 'El archivo no contiene productos.'], 422);
        }

        return response()->json(['rows' => $rows]);
    }

    public function store(Request $request, BulkProductImportService $importer): RedirectResponse
    {
        $request->merge([
            'rows' => collect($request->input('rows', []))
                ->map(fn ($row) => is_array($row) ? $this->normalizeRow($row) : $row)
                ->all(),
        ]);
        $validated = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:500'],
            'idempotency_key' => ['required', 'uuid'],
            'rows.*.name' => ['required', 'string', 'max:255'],
            'rows.*.barcode' => ['nullable', 'string', 'max:255'],
            'rows.*.price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'rows.*.purchase_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'rows.*.category' => ['required', 'string', 'max:255'],
            'rows.*.track_inventory' => ['required', 'boolean'],
            'rows.*.quantity' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.alert' => ['nullable', 'integer', 'min:0', 'max:2147483647'],
            'rows.*.short_description' => ['nullable', 'string', 'max:500'],
            'rows.*.long_description' => ['nullable', 'string', 'max:4000'],
            'rows.*.specifications' => ['nullable', 'string', 'max:2000'],
            'rows.*.meta_keywords' => ['nullable', 'string', 'max:500'],
        ], [
            'rows.required' => 'Debes cargar al menos un producto.',
            'rows.*.name.required' => 'El nombre del producto es obligatorio.',
            'rows.*.name.string' => 'El nombre debe ser texto.',
            'rows.*.barcode.string' => 'El código de barras debe ser texto o un número válido.',
            'rows.*.price.required' => 'El precio de venta es obligatorio.',
            'rows.*.price.numeric' => 'El precio de venta debe ser un número.',
            'rows.*.purchase_price.numeric' => 'El costo de compra debe ser un número.',
            'rows.*.category.required' => 'La categoría es obligatoria.',
            'rows.*.category.string' => 'La categoría debe ser texto.',
            'rows.*.track_inventory.required' => 'Indica si deseas controlar inventario.',
            'rows.*.track_inventory.boolean' => 'Controlar inventario debe ser Sí o No.',
            'rows.*.quantity.integer' => 'La cantidad debe ser un número entero.',
            'rows.*.quantity.min' => 'La cantidad no puede ser negativa.',
            'rows.*.alert.integer' => 'La alerta de inventario debe ser un número entero.',
            'rows.*.alert.min' => 'La alerta de inventario no puede ser negativa.',
        ]);

        $count = $importer->import($request->user()->store, $request->user(), $validated['rows'], $validated['idempotency_key']);

        return to_route('admin.products.index')->with('success', "Se importaron {$count} productos correctamente.");
    }

    /** @param array<string, mixed> $row */
    private function normalizeRow(array $row): array
    {
        return [
            'name' => $this->stringValue($row['name'] ?? $row['nombre'] ?? ''),
            'barcode' => $this->barcodeValue($row['barcode'] ?? $row['codigo_de_barras'] ?? ''),
            'price' => $row['price'] ?? $row['precio'] ?? '',
            'purchase_price' => $this->nullableValue($row['purchase_price'] ?? $row['costo'] ?? null),
            'category' => $this->stringValue($row['category'] ?? $row['categoria'] ?? ''),
            'track_inventory' => $this->booleanValue($row['track_inventory'] ?? $row['controlar_inventario'] ?? true),
            'quantity' => $row['quantity'] ?? $row['cantidad'] ?? 0,
            'alert' => $this->nullableValue($row['alert'] ?? $row['alerta'] ?? null),
            'short_description' => $this->stringValue($row['short_description'] ?? $row['descripcion_corta'] ?? ''),
            'long_description' => $this->stringValue($row['long_description'] ?? $row['descripcion_larga'] ?? ''),
            'specifications' => $this->stringValue($row['specifications'] ?? $row['especificaciones'] ?? ''),
            'meta_keywords' => $this->stringValue($row['meta_keywords'] ?? $row['palabras_clave'] ?? ''),
        ];
    }

    private function stringValue(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private function nullableValue(mixed $value): mixed
    {
        return filled($value) ? $value : null;
    }

    private function barcodeValue(mixed $value): string
    {
        if (is_float($value) || (is_string($value) && preg_match('/^[\d.]+e[+-]?\d+$/i', trim($value)))) {
            return number_format((float) $value, 0, '', '');
        }

        return $this->stringValue($value);
    }

    private function booleanValue(mixed $value): mixed
    {
        if (is_bool($value)) {
            return $value;
        }

        $normalized = mb_strtolower(trim((string) $value));

        if (in_array($normalized, ['si', 'sí', '1', 'true', 'verdadero', 'on'], true)) {
            return true;
        }
        if (in_array($normalized, ['no', '0', 'false', 'falso', 'off'], true)) {
            return false;
        }

        return $value;
    }
}
