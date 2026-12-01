<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BastEvidence extends Model
{
    protected $table = 'bast_evidence';
    protected $guarded = ['id'];
    protected $hidden = ['content'];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
