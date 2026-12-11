<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\User;

class Access {
    public static function assets(User $u) {
        $q = Asset::query();
        if ($u->admin()) {
            return $q;
        }
        $scope = $u->opdIdsForFunctions(['manager', 'responsible']);

        return $q->where(fn($q) => $q->whereIn('opd_id', $scope)->orWhere('holder_id', $u->id));
    }

    public static function view(User $u, Asset $a): void {
        abort_unless(self::assets($u)->whereKey($a->id)->exists(), 403);
    }

    public static function manage(User $u, ?Asset $a = null): void {
        abort_unless(
            $u->admin() || ($a ? $u->hasFunctionInOpd('manager', (int) $a->opd_id) : $u->hasFunction('manager')),
            403
        );
    }

    public static function canPrepareBast(User $u, Asset $a): bool {
        return $u->active &&
            ($u->admin() ||
                $u->hasFunctionInOpd('manager', (int) $a->opd_id) ||
                $u->hasFunctionInOpd('responsible', (int) $a->opd_id) ||
                ($a->holder_id === $u->id && $u->hasFunctionInOpd('holder', (int) $a->holderOpdId())) ||
                ($a->holder_id === null && $u->hasFunctionInOpd('holder', (int) $a->opd_id)));
    }

    public static function canPrepareForOthers(User $u, Asset $a): bool {
        return $u->active && ($u->admin() || $u->hasFunctionInOpd('manager', (int) $a->opd_id)
            || $u->hasFunctionInOpd('responsible', (int) $a->opd_id));
    }

    public static function preparationAssets(User $u) {
        return Asset::query()->operational()
            ->whereNotIn('assets.id', Bast::where('status', 'pending')->select('asset_id'))
            ->whereNotIn('assets.id', \Illuminate\Support\Facades\DB::table('bast_additional_assets')
                ->join('basts', 'basts.id', '=', 'bast_additional_assets.bast_id')->where('basts.status', 'pending')->select('bast_additional_assets.asset_id'))
            ->when(!$u->admin(), fn($q) => $q->where(fn($s) =>
            $s->whereIn('opd_id', $u->opdIdsForFunctions(['manager', 'responsible']))
                ->orWhere('holder_id', $u->id)
                ->orWhere(fn($a) => $a->whereNull('holder_id')->whereIn('opd_id', $u->opdIdsForFunctions(['holder'])))));
    }

    public static function prepareBast(User $u, Asset $a): void {
        abort_unless(self::canPrepareBast($u, $a), 403);
    }

    public static function canViewBast(User $u, Bast $b): bool {
        return $u->admin() ||
            in_array($u->id, [$b->manager_id, $b->user_id, $b->responsible_id], true) ||
            $u->hasFunctionInOpd('manager', (int) ($b->snapshot['asset']['opd_id'] ?? 0));
    }

    public static function canApproveBast(User $u, Bast $b): bool {
        return $u->active && $b->status === 'pending' &&
            $u->hasFunctionInOpd('manager', (int) $b->asset->opd_id);
    }

    public static function bast(User $u, Bast $b): void {
        abort_unless(self::canViewBast($u, $b), 403);
    }
}
