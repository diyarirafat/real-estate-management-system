<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $users = User::with(['role', 'branch'])
            ->get([
                'id',
                'name',
                'email',
                'phone',
                'role_id',
                'branch_id',
                'is_active',
            ]);

        return Inertia::render('users/index', [
            'users' => $users,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $roles = Role::whereIn('name', [
            'Branch Manager',
            'Employee',
        ])->get(['id', 'name']);

        $branches = Branch::orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('users/create', [
            'roles' => $roles,
            'branches' => $branches,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User;

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->password = $data['password'];
        $user->role_id = $data['role_id'];
        $user->branch_id = $data['branch_id'];
        $user->is_active = true;

        $user->save();

        event(new Registered($user));

        return redirect()->route('users.index');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): Response
    {
        if (! in_array($user->role?->name, ['Branch Manager', 'Employee'], true)) {
            abort(403);
        }

        $roles = Role::whereIn('name', [
            'Branch Manager',
            'Employee',
        ])->get(['id', 'name']);

        $branches = Branch::orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('users/edit', [
            'user' => $user->only([
                'id',
                'name',
                'email',
                'phone',
                'role_id',
                'branch_id',
            ]),
            'roles' => $roles,
            'branches' => $branches,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $emailChanged = $user->email !== $data['email'];

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->role_id = $data['role_id'];
        $user->branch_id = $data['branch_id'];

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->route('users.index');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if (! in_array($user->role?->name, ['Branch Manager', 'Employee'], true)) {
            abort(403);
        }

        if ($request->user()?->id === $user->id) {
            abort(403);
        }

        $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $user->is_active = $request->boolean('is_active');

        $user->save();

        return redirect()->route('users.index');
    }
}
