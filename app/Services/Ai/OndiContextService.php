<?php

namespace App\Services\Ai;

use App\Models\User;

class OndiContextService
{
    private const ORDER_STATUSES = [
        'recibido',
        'en_preparacion',
        'en_proceso',
        'despachado',
        'en_camino',
        'entregado',
        'cancelado',
    ];

    /** @return array{order_summary: array<string, mixed>|null, actions: array<int, string>} */
    public function for(User $user): array
    {
        $store = $user->store;
        $plan = $store?->plan ?? 'emprendedor';
        $superAdmin = $this->isSuperAdmin($user);
        $can = fn (string $permission): bool => $superAdmin || $user->can($permission);
        $hasPlan = fn (array $plans): bool => $superAdmin || in_array($plan, $plans, true);
        $actions = [];

        if ($plan !== 'creador_pdf' && $can('ver dashboard')) {
            $actions[] = 'dashboard';
        }
        if ($hasPlan(['emprendedor', 'negociante']) && $can('ver inventario')) {
            $actions[] = 'products.index';
        }
        if ($hasPlan(['emprendedor', 'negociante']) && $can('crear productos')) {
            $actions[] = 'products.create';
            $actions[] = 'products.import';
        }
        if ($hasPlan(['emprendedor', 'negociante']) && $can('gestionar categorias')) {
            $actions[] = 'categories.index';
        }

        $orderSummary = null;
        if ($hasPlan(['negociante']) && $can('ver ordenes')) {
            $actions[] = 'orders.index';
            $counts = $store->orders()
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->map(fn ($total) => (int) $total);
            $statuses = collect(self::ORDER_STATUSES)
                ->mapWithKeys(fn ($status) => [$status => (int) $counts->get($status, 0)])
                ->all();
            $knownTotal = array_sum($statuses);
            $total = $counts->sum();
            $orderSummary = [
                'total' => $total,
                'pending' => $statuses['recibido'] + $statuses['en_preparacion'] + $statuses['en_proceso'] + $statuses['despachado'] + $statuses['en_camino'],
                'statuses' => $statuses,
                'other' => max(0, $total - $knownTotal),
                'as_of' => now()->toIso8601String(),
            ];
        }
        if ($hasPlan(['negociante']) && $can('ver inventario')) {
            $actions[] = 'inventory.index';
        }
        if ($hasPlan(['negociante']) && $can('ver reportes')) {
            $actions[] = 'reports.index';
        }
        if ($hasPlan(['negociante']) && $can('ver clientes')) {
            $actions[] = 'customers.index';
        }
        if ($hasPlan(['negociante']) && $can('gestionar cupones')) {
            $actions[] = 'coupons.index';
        }
        if ($hasPlan(['negociante']) && $can('gestionar galeria')) {
            $actions[] = 'catalog-customization.index';
            $actions[] = 'gallery.index';
        }
        if ($hasPlan(['negociante', 'creador_pdf'])) {
            $actions[] = 'pdf-catalog.index';
        }

        return ['order_summary' => $orderSummary, 'actions' => $actions];
    }

    private function isSuperAdmin(User $user): bool
    {
        $emails = collect([(string) config('app.super_admin_email')])
            ->merge((array) config('app.super_admin_emails', []))
            ->filter()
            ->map(fn ($email) => strtolower(trim((string) $email)));

        return $emails->contains(strtolower($user->email));
    }
}
