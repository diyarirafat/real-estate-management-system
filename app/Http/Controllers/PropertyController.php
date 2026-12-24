<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\JsonResponse;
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

        $properties = Property::query()
            ->whereIn('branch_id', Branch::accessibleTo($user)->select('id'))
            ->orderBy('id')
            ->get(['id', 'title', 'branch_id']);

        if ($request->expectsJson()) {
            return response()->json($properties);
        }

        return Inertia::render('properties/index', [
            'properties' => $properties,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Property $property): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->getAttribute('branch_id'))
            ->exists();

        abort_unless($allowed, 403);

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
    public function update(Request $request, Property $property): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Property $property): void
    {
        //
    }
}
