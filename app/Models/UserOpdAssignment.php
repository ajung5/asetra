<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserOpdAssignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['functions' => 'array'];
    }

    public function opd()
    {
        return $this->belongsTo(Opd::class);
    }
}
