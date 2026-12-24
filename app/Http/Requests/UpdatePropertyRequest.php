<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Property;
use App\Models\User;

class UpdatePropertyRequest extends StorePropertyRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        $property = $this->route('property');

        if (! $user instanceof User) {
            return false;
        }

        if (! $property instanceof Property) {
            return false;
        }

        if (! $user->hasPermission('properties.edit')) {
            return false;
        }

        return Branch::accessibleTo($user)
            ->whereKey($property->getAttribute('branch_id'))
            ->exists();
    }
}
