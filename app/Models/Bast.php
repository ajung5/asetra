<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bast extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'approvals' => 'array', 'occurred_at' => 'date'];
    }

    /** The receiving OPD recorded at creation, not the user's mutable profile. */
    public function holderOpdId(): int
    {
        return (int) ($this->snapshot['holder_opd']['id'] ?? $this->snapshot['asset']['opd_id']);
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
