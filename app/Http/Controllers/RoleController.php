<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateRolePermissionRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Display roles and their assigned permissions.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $currentRole = $user->role()->value('name');

        if (! in_array($currentRole, ['Owner', 'Admin'], true)) {
            abort(403);
        }

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('id')
            ->get()
            ->map(function (Role $role) use ($currentRole) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'users_count' => $role->getAttribute('users_count'),
                    'permissions' => $role->permissions
                        ->pluck('id')
                        ->values()
                        ->all(),
                    'can_edit' => match ($role->name) {
                        'Admin' => $currentRole === 'Owner',
                        'Branch Manager', 'Employee' => true,
                        default => false,
                    },
                ];
            });

        $permissions = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('roles/index', [
            'roles' => $roles,
            'permissions' => $permissions,
        ]);
    }

    /**
     * Update permissions assigned to a role.
     */
    public function update(
        UpdateRolePermissionRequest $request,
        Role $role
    ): RedirectResponse {
        $data = $request->validated();

        DB::transaction(function () use ($role, $data) {
            $role->permissions()->sync($data['permissions']);
        });

        return redirect()->route('roles.index');
    }
}
