<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    // 1. One branch has many users

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // 2. One branch has many properties

    /** @return HasMany<Property, $this> */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    // 3. One branch has many transactions

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // 4. Determine which branches the user can access

    /** @return Builder<static> */
    public static function accessibleTo(User $user): Builder
    {
        $branches = static::query();

        // Inactive users cannot access any branch
        if (! $user->is_active) {
            return $branches->whereIn('id', []);
        }

        // Get the user's role
        $role = $user->role()->value('name');

        // Owner and Admin can access all branches
        if ($role === 'Owner' || $role === 'Admin') {
            return $branches;
        }

        // Branch Manager and Employee can access their own branch
        if ($role === 'Branch Manager' || $role === 'Employee') {

            if ($user->branch_id !== null) {
                return $branches->where('id', $user->branch_id);
            }
        }

        // Unassigned users and unknown roles cannot access any branch
        return $branches->whereIn('id', []);
    }
}
