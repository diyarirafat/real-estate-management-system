<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasPermission('branches.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:150|unique:branches,name',

            'address' => 'required|string|max:255',

            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^\+?(?=.*[0-9])[0-9 ()-]+$/',
            ],
        ];
    }
}
