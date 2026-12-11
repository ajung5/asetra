<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BastPreset extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'name', 'active', 'revision', 'content'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'revision' => 'integer', 'content' => 'array'];
    }

    public function documentSnapshot(): array
    {
        return $this->only(['id', 'type', 'name', 'revision', 'content']);
    }
}
