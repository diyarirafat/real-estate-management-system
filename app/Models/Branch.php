<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Property, $this> */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return Builder<static> */
    public static function accessibleTo(User $user): Builder
    {
        $branches = static::query();

        if (! $user->is_active) {
            return $branches->whereIn('id', []);
        }

        return match ($user->role()->value('name')) {
            'Owner', 'Admin' => $branches,

            'Branch Manager', 'Employee' => $user->branch_id === null
                ? $branches->whereIn('id', [])
                : $branches->whereKey($user->branch_id),

            default => $branches->whereIn('id', []),
        };
    }
}
