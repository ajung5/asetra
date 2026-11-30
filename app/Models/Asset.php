<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['acquired_at' => 'date', 'archived' => 'boolean', 'price' => 'decimal:2'];
    }

    public function opd()
    {
        return $this->belongsTo(Opd::class);
    }

    public function holder()
    {
        return $this->belongsTo(User::class, 'holder_id');
    }

    public function histories()
    {
        return $this->hasMany(AssetHistory::class);
    }
}
