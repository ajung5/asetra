<?php

namespace App\Services;

use App\Models\Bast;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

final class BastReport {
    public const STATUS = ['pending' => 'Menunggu persetujuan', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];

    public static function filters(Request $request): array {
        return $request->validate([
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...$request->filled('from') ? ['after_or_equal:from'] : []],
            'status' => 'nullable|in:pending,completed,cancelled',
            'document' => 'nullable|in:signed,missing',
            'q' => 'nullable|string|max:150'
        ]);
    }

    /** Scope matches Access::canViewBast: signers/preparer or manager of snapshot owner OPD. */
    public static function query(User $actor, string $type, array $filters): Builder {
        abort_unless(in_array($type, ['handover', 'return'], true), 404);
        $q = Bast::query()->where('type', $type);
        if (!$actor->admin()) {
            $scope = $actor->opdIdsForFunctions(['manager']);
            $q->where(function ($inner) use ($actor, $scope) {
                $inner
                    ->where('manager_id', $actor->id)
                    ->orWhere('user_id', $actor->id)
                    ->orWhere('responsible_id', $actor->id);
                if ($scope) {
                    $inner->orWhereIn('snapshot->asset->opd_id', $scope);
                }
            });
        }
        // Group all search alternatives under the existing actor/type scope.
        if (isset($filters['q']) && trim($filters['q']) !== '') {
            $term = '%' . trim($filters['q']) . '%';
            $q->where(fn ($search) => $search->where('number', 'like', $term)
                ->orWhere('snapshot->asset->name', 'like', $term)
                ->orWhere('snapshot->asset->inventory_id', 'like', $term)
                ->orWhereHas('additionalAssets', fn($a) => $a->where(fn($s) => $s->where('assets.name', 'like', $term)
                    ->orWhere('assets.inventory_id', 'like', $term)->orWhere('assets.serial', 'like', $term)))
                ->orWhere('snapshot->opd->name', 'like', $term)
                ->orWhere('snapshot->holder_opd->name', 'like', $term));
        }
        if (!empty($filters['from'])) {
            $q->whereDate('occurred_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $q->whereDate('occurred_at', '<=', $filters['to']);
        }
        if (!empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }
        if (($filters['document'] ?? null) === 'signed') {
            $q->where('status', 'completed')->whereHas('signedDocument');
        }
        if (($filters['document'] ?? null) === 'missing') {
            $q->where('status', 'completed')->whereDoesntHave('signedDocument');
        }
        return $q;
    }

    public static function metrics(Builder $q, array $filters): array {
        $counts = (clone $q)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $completed = (int) ($counts['completed'] ?? 0);
        $signed = (clone $q)->where('status', 'completed')->whereHas('signedDocument')->count();
        $end = CarbonImmutable::parse($filters['to'] ?? now())->startOfMonth();
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $start = $end->subMonthsNoOverflow($i);
            $months[] = [
                'label' => $start->format('m/Y'),
                'count' => (clone $q)
                    ->where('status', 'completed')
                    ->whereDate('occurred_at', '>=', $start->toDateString())
                    ->whereDate('occurred_at', '<', $start->addMonth()->toDateString())
                    ->count()
            ];
        }
        return [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts['pending'] ?? 0),
            'completed' => $completed,
            'cancelled' => (int) ($counts['cancelled'] ?? 0),
            'signed' => $signed,
            'missing' => $completed - $signed,
            'months' => $months,
            'peak' => max(1, max(array_column($months, 'count')))
        ];
    }
}
