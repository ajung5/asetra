<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetDisposalEvidence extends Model {
    protected $table = 'asset_disposal_evidence';
    protected $guarded = ['id'];
    protected $hidden = ['content'];
    public function disposal() {
        return $this->belongsTo(AssetDisposal::class, 'asset_disposal_id');
    }
}
