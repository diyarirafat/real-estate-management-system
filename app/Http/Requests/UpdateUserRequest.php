<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $currentUser = $this->user();
        $user = $this->route('user');

        if (! $currentUser instanceof User) {
            return false;
        }

        if (! $user instanceof User) {
            return false;
        }

        if (! $currentUser->hasPermission('users.manage')) {
            return false;
        }

        return in_array($user->role?->name, [
            'Branch Manager',
            'Employee',
        ], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $currentUser */
        $currentUser = $this->user();

        /** @var User $user */
        $user = $this->route('user');

        $allowedRoles = Role::whereIn('name', [
            'Branch Manager',
            'Employee',
        ])->pluck('id')->all();

        $allowedBranches = Branch::accessibleTo($currentUser)
            ->pluck('id')
            ->all();

        return [
            'name' => 'required|string|max:255',

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],

            'phone' => 'nullable|string|max:30',

            'role_id' => [
                'required',
                'integer',
                Rule::in($allowedRoles),
            ],

            'branch_id' => [
                'required',
                'integer',
                Rule::in($allowedBranches),
            ],
        ];
    }
}
