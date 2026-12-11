<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model {
    protected $guarded = ['id'];

    protected static function booted(): void {
        static::saving(function (Asset $asset): void {
            if ($asset->exists && !$asset->isDirty(['category', 'category_id'])) {
                return;
            }
            $name = trim((string) $asset->category);
            if ($name === '') {
                throw new \InvalidArgumentException('Kategori aset wajib diisi.');
            }
            // HTTP and Excel paths validate against the master before saving.
            // Trusted internal seeders and model writes can register a legacy label.
            $category = AssetCategory::firstOrCreate(
                ['name_key' => AssetCategory::key($name)],
                ['name' => $name]
            );
            $asset->category_id = $category->id;
            $asset->category = $category->name;
        });
    }

    public function assetCategory() {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    protected function casts(): array {
        return [
            'acquired_at' => 'date',
            'photo_ids' => 'array',
            'category_id' => 'integer',
            'archived' => 'boolean',
            'ever_bast' => 'boolean',
            'price' => 'decimal:2',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
            'coordinate_source' => 'string',
            'show_map_on_qr' => 'boolean',
        ];
    }

    /** Soft deletion is a retained lifecycle state, not a global Eloquent scope.
     * Historical BAST, QR and authorized detail routes remain readable. */
    public function lifecycleState(): string {
        $state = $this->lifecycle_state ?? 'active';
        return $state === 'active' && $this->archived ? 'archived' : $state;
    }

    public function isOperational(): bool {
        return $this->lifecycleState() === 'active';
    }

    public function scopeOperational($query) {
        return $query->where('lifecycle_state', 'active')->where('archived', false);
    }

    public function disposals() {
        return $this->hasMany(AssetDisposal::class);
    }

    public function opd() {
        return $this->belongsTo(Opd::class);
    }

    public function holder() {
        return $this->belongsTo(User::class, 'holder_id');
    }

    /** OPD of the current custodian, fixed by the completed handover. */
    public function holderOpdId(): ?int {
        if (!$this->holder_id) {
            return null;
        }
        $handover = Bast::forAsset($this->id)
            ->where('type', 'handover')
            ->where('status', 'completed')
            ->where('user_id', $this->holder_id)
            ->latest('id')
            ->first();

        // Legacy handovers were restricted to the owner OPD.
        return $handover?->holderOpdId() ?? (int) $this->opd_id;
    }

    public function histories() {
        return $this->hasMany(AssetHistory::class);
    }
}
