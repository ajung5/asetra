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

    public function signerSlots(): array {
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

    public function asset() {
        return $this->belongsTo(Asset::class);
    }
}
