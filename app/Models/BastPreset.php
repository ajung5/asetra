<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BastPreset extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'asset_scope', 'name', 'active', 'revision', 'content'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'revision' => 'integer', 'content' => 'array'];
    }

    public const ASSET_SCOPES = ['single' => '1 item aset', 'multiple' => 'Lebih dari 1 item aset'];

    public static function scopeForCount(int $count): string
    {
        return $count > 1 ? 'multiple' : 'single';
    }

    public static function standard(string $type, string $scope): ?self
    {
        return self::where('default_key', $type.':'.$scope)->first();
    }

    // Revision 1 uses the original renderer, preserving existing geometry.
    public function usesOriginalLayout(): bool
    {
        return $this->default_key !== null && $this->revision === 1;
    }

    public function documentSnapshot(): array
    {
        return $this->only(['id', 'type', 'asset_scope', 'name', 'revision', 'content', 'default_key']);
    }
}
