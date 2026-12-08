<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Opd extends Model {
    protected $guarded = ['id'];

    public function users() {
        return $this->hasMany(User::class);
    }

    public function additionalUsers() {
        return $this->belongsToMany(User::class, 'user_opd_assignments');
    }

    public function assets() {
        return $this->hasMany(Asset::class);
    }

    protected function casts(): array {
        return ['latitude' => 'decimal:6', 'longitude' => 'decimal:6'];
    }
}
