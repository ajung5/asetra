<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model {
    public const CATEGORY_SUGGESTIONS = [
        'Jaringan', 'Persandian', 'Keamanan Informasi', 'Komputer',
        'Komunikasi', 'CCTV dan Pengawasan', 'Server dan Penyimpanan',
        'Perangkat Pendukung', 'Elektronik', 'Lainnya',
    ];

    protected $guarded = ['id'];

    protected function casts(): array {
        return [
            'acquired_at' => 'date',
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
        $handover = Bast::where('asset_id', $this->id)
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
