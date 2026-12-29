<?php

namespace App\Http\Requests;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateRolePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $role = $this->route('role');

        if (! $user instanceof User || ! $role instanceof Role) {
            return false;
        }

        if (! $user->hasPermission('roles.manage')) {
            return false;
        }

        $currentRole = $user->role()->value('name');

        if ($role->name === 'Owner') {
            return false;
        }

        if ($role->name === 'Admin') {
            return $currentRole === 'Owner';
        }

        return in_array($currentRole, ['Owner', 'Admin'], true)
            && in_array($role->name, ['Branch Manager', 'Employee'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'permissions' => ['present', 'array', 'list'],
            'permissions.*' => [
                'required',
                'integer',
                'distinct',
                'exists:permissions,id',
            ],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Role $role */
                $role = $this->route('role');

                $permissions = Permission::query()
                    ->whereIn('id', $this->array('permissions'))
                    ->pluck('name')
                    ->all();

                if (in_array($role->name, ['Branch Manager', 'Employee'], true)) {
                    $restricted = [
                        'users.manage',
                        'roles.manage',
                        'branches.manage',
                    ];

                    if (array_intersect($permissions, $restricted) !== []) {
                        $validator->errors()->add(
                            'permissions',
                            'Administrative permissions cannot be assigned to staff.'
                        );
                    }
                }

                if (! in_array('dashboard.view', $permissions, true)) {
                    $validator->errors()->add(
                        'permissions',
                        'Dashboard access is required for every role.'
                    );
                }

                $dependencies = [
                    'properties.create' => 'properties.view',
                    'properties.edit' => 'properties.view',
                    'properties.delete' => 'properties.view',
                    'agreements.manage' => 'agreements.create',
                    'finance.manage' => 'finance.view',
                ];

                foreach ($dependencies as $permission => $required) {
                    if (
                        in_array($permission, $permissions, true)
                        && ! in_array($required, $permissions, true)
                    ) {
                        $validator->errors()->add(
                            'permissions',
                            "{$permission} requires {$required}."
                        );
                    }
                }
            },
        ];
    }
}
