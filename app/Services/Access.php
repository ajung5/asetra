<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\Bast;
use App\Models\User;

class Access
{
    public static function assets(User $u)
    {
        $q = Asset::query();
        if ($u->admin()) {
            return $q;
        }if ($u->hasFunction('manager') || $u->hasFunction('responsible')) {
            return $q->where('opd_id', $u->opd_id);
        }

return $q->where('holder_id', $u->id);
    }

    public static function view(User $u, Asset $a): void
    {
        abort_unless(self::assets($u)->whereKey($a->id)->exists(), 403);
    }

    public static function manage(User $u, ?Asset $a = null): void
    {
        abort_unless($u->admin() || $u->hasFunction('manager'), 403);
        if ($a) {
            self::view($u, $a);
        }
    }

    public static function bast(User $u, Bast $b): void
    {
        abort_unless($u->admin() || in_array($u->id, [$b->manager_id, $b->user_id, $b->responsible_id], true) || ($u->hasFunction('manager') && $u->opd_id === $b->snapshot['asset']['opd_id']), 403);
    }
}
