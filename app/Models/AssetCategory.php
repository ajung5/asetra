<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model {
    protected $fillable = ['name', 'name_key'];

    public static function key(string $name): string {
        return mb_strtolower(trim($name));
    }

    public static function names() {
        return self::orderBy('name')->pluck('name');
    }

    public function assets() {
        return $this->hasMany(Asset::class, 'category', 'name');
    }
}
