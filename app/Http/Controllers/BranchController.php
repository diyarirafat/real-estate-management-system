<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBranchRequest;
use App\Http\Requests\UpdateBranchRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    /**
     * Display all branches.
     */
    public function index(): Response
    {
        $branches = Branch::query()
            ->select(['id', 'name', 'address', 'phone'])
            ->withCount(['users', 'properties'])
            ->orderBy('name')
            ->get();

        return Inertia::render('branches/index', [
            'branches' => $branches,
        ]);
    }

    /**
     * Display the branch creation form.
     */
    public function create(): Response
    {
        return Inertia::render('branches/create');
    }

    /**
     * Store a new branch.
     */
    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $branch = new Branch;

        $branch->name = $data['name'];
        $branch->address = $data['address'];
        $branch->phone = $data['phone'] ?? null;

        $branch->save();

        return redirect()->route('branches.index');
    }

    /**
     * Display the branch editing form.
     */
    public function edit(Branch $branch): Response
    {
        return Inertia::render('branches/edit', [
            'branch' => $branch->only([
                'id',
                'name',
                'address',
                'phone',
            ]),
        ]);
    }

    /**
     * Update an existing branch.
     */
    public function update(
        UpdateBranchRequest $request,
        Branch $branch
    ): RedirectResponse {
        $data = $request->validated();

        $branch->name = $data['name'];
        $branch->address = $data['address'];
        $branch->phone = $data['phone'] ?? null;

        $branch->save();

        return redirect()->route('branches.index');
    }
}
