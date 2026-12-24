<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePropertyRequest;
use App\Http\Requests\UpdatePropertyRequest;
use App\Models\Branch;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class PropertyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse|InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)->select('id');

        $query = Property::query()
            ->whereIn('branch_id', $branches)
            ->orderBy('id');

        if ($request->expectsJson()) {
            return response()->json(
                $query->get(['id', 'title', 'branch_id'])
            );
        }

        $properties = $query->get([
            'id',
            'title',
            'branch_id',
            'type',
            'purpose',
            'area',
            'price',
            'status',
        ]);

        return Inertia::render('properties/index', [
            'properties' => $properties,
            'canCreate' => $user->hasPermission('properties.create')
                && $branches->exists(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($branches->isEmpty()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return Inertia::render('properties/create', [
            'branches' => $branches,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePropertyRequest $request): JsonResponse|RedirectResponse
    {
        $property = new Property;

        $property->fill($request->validated());

        $property->setAttribute('status', 'available');

        $property->save();

        if ($request->expectsJson()) {
            return response()->json($property->only([
                'id',
                'title',
                'branch_id',
                'status',
            ]), Response::HTTP_CREATED);
        }

        return to_route('properties.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->getAttribute('branch_id'))
            ->exists();

        abort_unless($allowed, Response::HTTP_FORBIDDEN);

        return response()->json($property->only([
            'id',
            'title',
            'branch_id',
        ]));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Property $property): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $property->fill($request->validated());

        $property->save();

        return response()->json($property->only([
            'id',
            'title',
            'branch_id',
            'status',
        ]), Response::HTTP_OK);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! $user->hasPermission('properties.delete')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->getAttribute('branch_id'))
            ->exists();

        if (! $allowed) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if ($property->agreements()->exists()) {
            return response()->json([
                'message' => 'Cannot delete a property with existing agreements.',
            ], Response::HTTP_CONFLICT);
        }

        $property->delete();

        return response()->json([
            'message' => 'Property deleted successfully.',
        ], Response::HTTP_OK);
    }
}
