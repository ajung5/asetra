<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'functions' => 'array', 'active' => 'boolean'];
    }

    public function hasFunction(string $f): bool
    {
        return in_array($f, $this->functions ?? [], true);
    }

    public function admin(): bool
    {
        return $this->role === 'admin';
    }

    public function opd()
    {
        return $this->belongsTo(Opd::class);
    }
}
