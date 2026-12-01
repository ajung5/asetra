<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable {
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array {
        return ['password' => 'hashed', 'functions' => 'array', 'active' => 'boolean'];
    }

    public function hasFunction(string $f): bool {
        return in_array($f, $this->functions ?? [], true) ||
            $this->additionalAssignments()
                ->get()
                ->contains(fn($assignment) => in_array($f, $assignment->functions ?? [], true));
    }

    public function additionalAssignments() {
        return $this->hasMany(UserOpdAssignment::class);
    }

    public function scopeAssignedTo($query, int $opdId) {
        return $query->where(
            fn($q) => $q
                ->where('users.opd_id', $opdId)
                ->orWhereHas('additionalAssignments', fn($a) => $a->where('opd_id', $opdId))
        );
    }

    public function functionsForOpd(int $opdId): array {
        if ((int) $this->opd_id === $opdId) {
            return $this->functions ?? [];
        }

        return $this->additionalAssignments()->where('opd_id', $opdId)->first()?->functions ?? [];
    }

    public function positionForOpd(int $opdId): ?string {
        if ((int) $this->opd_id === $opdId) {
            return $this->position;
        }

        return $this->additionalAssignments()->where('opd_id', $opdId)->first()?->position;
    }

    public function hasFunctionInOpd(string $function, int $opdId): bool {
        return in_array($function, $this->functionsForOpd($opdId), true);
    }

    public function opdIdsForFunctions(array $functions): array {
        $ids = [];
        if ($this->opd_id && array_intersect($functions, $this->functions ?? [])) {
            $ids[] = (int) $this->opd_id;
        }
        foreach ($this->additionalAssignments()->get() as $assignment) {
            if (array_intersect($functions, $assignment->functions ?? [])) {
                $ids[] = (int) $assignment->opd_id;
            }
        }

        return array_values(array_unique($ids));
    }

    public function admin(): bool {
        return $this->role === 'admin';
    }

    public function opd() {
        return $this->belongsTo(Opd::class);
    }
}
