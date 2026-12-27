<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasPermission('users.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        $allowedRoles = Role::whereIn('name', [
            'Branch Manager',
            'Employee',
        ])->pluck('id')->all();

        $allowedBranches = Branch::accessibleTo($user)
            ->pluck('id')
            ->all();

        return [
            'name' => 'required|string|max:255',

            'email' => 'required|string|email|max:255|unique:users,email',

            'phone' => 'nullable|string|max:30',

            'password' => [
                'required',
                'string',
                'confirmed',
                Password::defaults(),
            ],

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
