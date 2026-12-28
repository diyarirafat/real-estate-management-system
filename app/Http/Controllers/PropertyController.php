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
    // 1. INDEX - Display and search accessible properties

    public function index(Request $request): JsonResponse|InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)->select('id');

        $query = Property::whereIn('branch_id', $branches)
            ->orderBy('id');

        // Get search and filter values

        $search = $request->string('search')->trim()->toString();
        $type = $request->string('type')->toString();
        $purpose = $request->string('purpose')->toString();
        $status = $request->string('status')->toString();

        // Search by property title or address

        if ($search !== '') {
            $query->where(function ($properties) use ($search) {
                $properties->where('title', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Filter by property type

        if ($type !== '') {
            $query->where('type', $type);
        }

        // Filter by property purpose

        if ($purpose !== '') {
            $query->where('purpose', $purpose);
        }

        // Filter by property status

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($request->expectsJson()) {
            $properties = $query->get([
                'id',
                'title',
                'branch_id',
            ]);

            return response()->json($properties);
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

        $canCreate = $user->hasPermission('properties.create')
            && $branches->exists();

        return Inertia::render('properties/index', [
            'properties' => $properties,
            'canCreate' => $canCreate,

            'filters' => [
                'search' => $search,
                'type' => $type,
                'purpose' => $purpose,
                'status' => $status,
            ],
        ]);
    }

    // 2. CREATE - Display the creation form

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

    // 3. STORE - Save a new property

    public function store(StorePropertyRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        $property = new Property;

        $property->branch_id = $data['branch_id'];
        $property->title = $data['title'];
        $property->type = $data['type'];
        $property->purpose = $data['purpose'];
        $property->address = $data['address'];
        $property->area = $data['area'];
        $property->price = $data['price'];

        if (array_key_exists('description', $data)) {
            $property->description = $data['description'];
        }

        $property->status = 'available';

        $property->save();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $property->id,
                'title' => $property->title,
                'branch_id' => $property->branch_id,
                'status' => $property->status,
            ], Response::HTTP_CREATED);
        }

        return redirect()->route('properties.index');
    }

    // 4. SHOW - Display property details

    public function show(Request $request, Property $property): JsonResponse|InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->branch_id)
            ->exists();

        if (! $allowed) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $property->id,
                'title' => $property->title,
                'branch_id' => $property->branch_id,
            ]);
        }

        return Inertia::render('properties/show', [
            'property' => $property->only([
                'id',
                'title',
                'branch_id',
                'type',
                'purpose',
                'address',
                'area',
                'price',
                'status',
                'description',
            ]),

            'branchName' => $property->branch()->value('name'),
        ]);
    }

    // 5. EDIT - Display the editing form

    public function edit(Request $request, Property $property): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name']);

        if (! $branches->contains('id', $property->branch_id)) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return Inertia::render('properties/edit', [
            'property' => $property->only([
                'id',
                'branch_id',
                'title',
                'type',
                'purpose',
                'address',
                'area',
                'price',
                'description',
            ]),

            'branches' => $branches,
        ]);
    }

    // 6. UPDATE - Update an existing property

    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        $property->branch_id = $data['branch_id'];
        $property->title = $data['title'];
        $property->type = $data['type'];
        $property->purpose = $data['purpose'];
        $property->address = $data['address'];
        $property->area = $data['area'];
        $property->price = $data['price'];

        if (array_key_exists('description', $data)) {
            $property->description = $data['description'];
        }

        $property->save();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $property->id,
                'title' => $property->title,
                'branch_id' => $property->branch_id,
                'status' => $property->status,
            ], Response::HTTP_OK);
        }

        return redirect()->route('properties.index');
    }

    // 7. DESTROY - Delete a property

    public function destroy(Request $request, Property $property): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! $user->hasPermission('properties.delete')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->branch_id)
            ->exists();

        if (! $allowed) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if ($property->agreements()->exists()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Cannot delete a property with existing agreements.',
                ], Response::HTTP_CONFLICT);
            }

            return redirect()->back()->withErrors([
                'property' => 'Cannot delete a property with existing agreements.',
            ]);
        }

        $property->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Property deleted successfully.',
            ], Response::HTTP_OK);
        }

        return redirect()->route('properties.index');
    }
}
