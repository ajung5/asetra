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
                $u->hasFunctionInOpd('responsible', (int) $a->opd_id));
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
