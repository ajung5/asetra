<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetDisposal extends Model {
    protected $guarded = ['id'];
    protected function casts(): array {
        return ['record' => 'array', 'reviewed_at' => 'datetime', 'finalized_at' => 'datetime'];
    }
    public function asset() {
        return $this->belongsTo(Asset::class);
    }
    public function proposer() {
        return $this->belongsTo(User::class, 'proposed_by');
    }
    public function evidence() {
        return $this->hasMany(AssetDisposalEvidence::class);
    }
}
