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

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
