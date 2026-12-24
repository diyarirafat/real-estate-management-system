<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasPermission('properties.create')
            && Branch::accessibleTo($user)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        $allowedBranches = Branch::accessibleTo($user)
            ->pluck('id')
            ->all();

        return [
            'branch_id' => [
                'required',
                'integer',
                Rule::in($allowedBranches),
            ],

            'title' => 'required|string|max:255',

            'type' => 'required|in:house,apartment,land',

            'purpose' => 'required|in:sale,rent',

            'address' => 'required|string|max:255',

            'area' => 'required|numeric|gt:0|decimal:0,2|max:99999999.99',

            'price' => 'required|numeric|gt:0|decimal:0,2|max:9999999999999.99',

            'description' => 'nullable|string|max:5000',

            'status' => 'prohibited',
        ];
    }
}
