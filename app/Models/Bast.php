<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Bast extends Model {
    protected $guarded = ['id'];

    protected function casts(): array {
        return ['snapshot' => 'array', 'approvals' => 'array', 'occurred_at' => 'date'];
    }

    /** The receiving OPD recorded at creation, not the user's mutable profile. */
    public function holderOpdId(): int {
        return (int) ($this->snapshot['holder_opd']['id'] ?? $this->snapshot['asset']['opd_id']);
    }

    /** Unversioned snapshots retain the original three-party approval scheme. */
    public function twoParty(): bool {
        return ($this->snapshot['approval_scheme'] ?? null) === 'two_party';
    }

    /** Pending transactions use the current workflow; closed documents retain their recorded approval scheme. */
    public function managerOnlyApproval(): bool {
        return $this->status === 'pending' || ($this->snapshot['approval_mode'] ?? null) === 'manager_only';
    }

    public function signerSlots(): array {
        if ($this->managerOnlyApproval()) {
            return ['manager' => $this->snapshot['approved_by']['id'] ?? $this->manager_id];
        }
        return $this->twoParty()
            ? ['responsible' => $this->responsible_id, 'user' => $this->user_id]
            : ['manager' => $this->manager_id, 'user' => $this->user_id, 'responsible' => $this->responsible_id];
    }

    public function signerSlot(int $id): ?string {
        foreach ($this->signerSlots() as $slot => $userId) {
            if ((int) $userId === $id) {
                return $slot;
            }
        }
        return null;
    }

    public function approvalCount(): int {
        if ($this->status === 'pending' && $this->managerOnlyApproval()) {
            return 0;
        }
        return count(array_intersect_key($this->approvals ?? [], $this->signerSlots()));
    }

    public function evidence() {
        return $this->hasMany(BastEvidence::class);
    }

    public function draftDocument(): HasOne {
        return $this->hasOne(BastEvidence::class)->where('kind', 'draft');
    }

    public function signedDocument() {
        return $this->hasOne(BastEvidence::class)->where('kind', 'signed');
    }

    public function additionalAssets() {
        return $this->belongsToMany(Asset::class, 'bast_additional_assets');
    }

    public function scopeForAsset($query, int $id) {
        return $query->where(fn($q) => $q->where('asset_id', $id)
            ->orWhereHas('additionalAssets', fn($a) => $a->whereKey($id)));
    }

    public function assetIds(): array {
        return array_values(array_unique([(int) $this->asset_id, ...$this->additionalAssets()->pluck('assets.id')->map(fn($id) => (int) $id)->all()]));
    }

    public function assetsSnapshot(): array {
        return $this->snapshot['assets'] ?? [$this->snapshot['asset']];
    }

    public function asset() {
        return $this->belongsTo(Asset::class);
    }
}
