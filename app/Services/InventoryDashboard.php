<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** Read-only dashboard metrics; reuse the existing authorization scopes. */
final class InventoryDashboard
{
    public static function metrics(User $actor, ?Builder $filteredAssets = null): array
    {
        // Strip sorting and eager loads; aggregate the full authorized result, not the page.
        $assets = $filteredAssets === null
            ? Access::assets($actor)
            : (clone $filteredAssets)->reorder()->withoutEagerLoads();
        $end = CarbonImmutable::parse(now())->startOfMonth();
        $start = $end->subMonthsNoOverflow(11);
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $month = $start->addMonthsNoOverflow($i);
            $months[$month->format('Y-m')] = ['label' => $month->format('m/y'), 'handover' => 0, 'return' => 0];
        }
        // Group by the native date column to remain portable across SQLite and MySQL.
        // This transfers daily aggregates rather than individual transaction snapshots.
        foreach (['handover', 'return'] as $type) {
            $transactions = BastReport::query($actor, $type, []);
            if ($filteredAssets !== null) {
                $transactions->whereIn('asset_id', (clone $assets)->select('assets.id')->toBase());
            }
            $daily = $transactions
                ->where('status', 'completed')
                ->where('occurred_at', '>=', $start->toDateString())
                ->where('occurred_at', '<', $end->addMonth()->toDateString())
                ->selectRaw('occurred_at, COUNT(*) as aggregate')
                ->groupBy('occurred_at')
                ->toBase()->get();
            foreach ($daily as $day) {
                $key = substr((string) $day->occurred_at, 0, 7);
                if (isset($months[$key])) $months[$key][$type] += (int) $day->aggregate;
            }
        }
        $active = (clone $assets)->operational()
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(price), 0) as value, COALESCE(SUM(CASE WHEN holder_id IS NULL THEN 1 ELSE 0 END), 0) as available')
            ->toBase()->first();
        $total = (int) $active->total;
        $available = (int) $active->available;
        return [
            'total' => $total,
            'value' => $active->value,
            'available' => $available,
            'used' => $total - $available,
            'inactive' => (clone $assets)
                ->where(fn ($q) => $q->where('lifecycle_state', '!=', 'active')->orWhere('archived', true))
                ->count(),
            'months' => array_values($months),
            'peak' => max(1, max(array_column($months, 'handover')), max(array_column($months, 'return'))),
        ];
    }
}
