<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgreementRequest;
use App\Http\Requests\UpdateAgreementRequest;
use App\Models\Agreement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class AgreementController extends Controller
{
    // 1. INDEX - Display accessible agreements

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)
            ->select('id');

        $properties = Property::whereIn('branch_id', $branches)
            ->select('id');

        $agreements = Agreement::whereIn('property_id', $properties)
            ->with([
                'property:id,title,branch_id',
                'customer:id,name,phone',
                'user:id,name',
            ])
            ->orderByDesc('id')
            ->get();

        $canCreate = $user->hasPermission('agreements.create')
            && $branches->exists();

        $canManage = $user->hasPermission('agreements.manage');

        return Inertia::render('agreements/index', [
            'agreements' => $agreements,
            'canCreate' => $canCreate,
            'canManage' => $canManage,
        ]);
    }

    // 2. CREATE - Display the agreement creation form

    public function create(Request $request): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $branches = Branch::accessibleTo($user)
            ->select('id');

        if (! $branches->exists()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $properties = Property::whereIn('branch_id', $branches)
            ->where('status', 'available')
            ->orderBy('title')
            ->get([
                'id',
                'title',
                'branch_id',
                'purpose',
                'price',
            ]);

        $customers = Customer::orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        return Inertia::render('agreements/create', [
            'properties' => $properties,
            'customers' => $customers,
        ]);
    }

    // 3. STORE - Save a new agreement

    public function store(StoreAgreementRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();

        DB::transaction(function () use ($data, $user) {

            $property = Property::whereKey($data['property_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // Check branch access

            $allowed = Branch::accessibleTo($user)
                ->whereKey($property->branch_id)
                ->exists();

            if (! $allowed) {
                abort(Response::HTTP_FORBIDDEN);
            }

            // Check property availability

            if ($property->status !== 'available') {
                throw ValidationException::withMessages([
                    'property_id' => 'This property is no longer available.',
                ]);
            }

            // Check property purpose

            if ($property->purpose !== $data['type']) {
                throw ValidationException::withMessages([
                    'type' => 'The agreement type must match the property purpose.',
                ]);
            }

            // Check for an existing active agreement

            $activeAgreement = $property->agreements()
                ->where('status', 'active')
                ->exists();

            // Check for an existing completed sale

            $completedSale = $property->agreements()
                ->where('type', 'sale')
                ->where('status', 'completed')
                ->exists();

            if ($activeAgreement || $completedSale) {
                throw ValidationException::withMessages([
                    'property_id' => 'This property already has a conflicting agreement.',
                ]);
            }

            // Check the authenticated user ID

            $userId = $user->id;

            if ($userId <= 0) {
                abort(Response::HTTP_FORBIDDEN);
            }

            // Create the agreement

            $agreement = new Agreement;

            $agreement->property_id = $data['property_id'];
            $agreement->customer_id = $data['customer_id'];
            $agreement->user_id = $userId;
            $agreement->type = $data['type'];
            $agreement->amount = $data['amount'];
            $agreement->agreement_date = $data['agreement_date'];
            $agreement->notes = $data['notes'] ?? null;

            // Sale agreement

            if ($data['type'] === 'sale') {
                $agreement->status = 'completed';
                $agreement->start_date = null;
                $agreement->end_date = null;

                $property->status = 'sold';
            }

            // Rental agreement

            if ($data['type'] === 'rent') {
                $agreement->status = 'active';
                $agreement->start_date = $data['start_date'];
                $agreement->end_date = $data['end_date'];

                $property->status = 'rented';
            }

            $agreement->save();

            $property->save();
        });

        return redirect()->route('agreements.index');
    }

    // 4. SHOW - Display agreement details

    public function show(
        Request $request,
        Agreement $agreement
    ): InertiaResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $this->checkBranchAccess($user, $agreement);

        $agreement->load([
            'property:id,title,branch_id,address,status',
            'customer:id,name,phone,address',
            'user:id,name',
        ]);

        $canManage = $user->hasPermission('agreements.manage');

        return Inertia::render('agreements/show', [
            'agreement' => $agreement,
            'canManage' => $canManage,
        ]);
    }

    // 5. EDIT - Display the editing form

    public function edit(
        Request $request,
        Agreement $agreement
    ): InertiaResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! $user->hasPermission('agreements.manage')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $this->checkBranchAccess($user, $agreement);

        if ($agreement->status !== 'active') {
            abort(Response::HTTP_FORBIDDEN);
        }

        $agreement->load([
            'property:id,title,branch_id',
            'customer:id,name,phone',
        ]);

        $customers = Customer::orderBy('name')
            ->get([
                'id',
                'name',
                'phone',
            ]);

        return Inertia::render('agreements/edit', [
            'agreement' => $agreement,
            'customers' => $customers,
        ]);
    }

    // 6. UPDATE - Update an active agreement

    public function update(
        UpdateAgreementRequest $request,
        Agreement $agreement
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $data = $request->validated();

        DB::transaction(function () use ($agreement, $data, $user) {

            $property = Property::whereKey($agreement->property_id)
                ->lockForUpdate()
                ->firstOrFail();

            $agreement = Agreement::whereKey($agreement->id)
                ->where('property_id', $property->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->checkBranchAccess($user, $agreement);

            if ($agreement->status !== 'active') {
                abort(Response::HTTP_FORBIDDEN);
            }

            $agreement->customer_id = $data['customer_id'];
            $agreement->amount = $data['amount'];
            $agreement->agreement_date = $data['agreement_date'];

            if (array_key_exists('notes', $data)) {
                $agreement->notes = $data['notes'];
            }

            if ($agreement->type === 'rent') {
                $agreement->start_date = $data['start_date'];
                $agreement->end_date = $data['end_date'];
            }

            $agreement->save();
        });

        return redirect()->route('agreements.index');
    }

    // 7. CANCEL - Cancel an active rental agreement

    public function cancel(
        Request $request,
        Agreement $agreement
    ): RedirectResponse {
        return $this->finishRental(
            $request,
            $agreement,
            'cancelled'
        );
    }

    // 8. COMPLETE - Complete an active rental agreement

    public function complete(
        Request $request,
        Agreement $agreement
    ): RedirectResponse {
        return $this->finishRental(
            $request,
            $agreement,
            'completed'
        );
    }

    // Check agreement branch access

    private function checkBranchAccess(
        User $user,
        Agreement $agreement
    ): void {
        $property = $agreement->property;

        if (! $property) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $allowed = Branch::accessibleTo($user)
            ->whereKey($property->branch_id)
            ->exists();

        if (! $allowed) {
            abort(Response::HTTP_FORBIDDEN);
        }
    }

    // Shared logic for cancelling and completing rentals

    private function finishRental(
        Request $request,
        Agreement $agreement,
        string $status
    ): RedirectResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        if (! $user->hasPermission('agreements.manage')) {
            abort(Response::HTTP_FORBIDDEN);
        }

        $this->checkBranchAccess($user, $agreement);

        DB::transaction(function () use ($agreement, $status, $user) {

            $property = Property::whereKey($agreement->property_id)
                ->lockForUpdate()
                ->firstOrFail();

            $agreement = Agreement::whereKey($agreement->id)
                ->where('property_id', $property->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->checkBranchAccess($user, $agreement);

            // Check agreement type and status

            if ($agreement->type !== 'rent' ||
                $agreement->status !== 'active') {

                throw ValidationException::withMessages([
                    'agreement' => 'Only active rental agreements can be cancelled or completed.',
                ]);
            }

            // Update agreement status

            if ($status === 'cancelled') {
                $agreement->status = 'cancelled';
            } elseif ($status === 'completed') {
                $agreement->status = 'completed';
            } else {
                abort(Response::HTTP_BAD_REQUEST);
            }

            $agreement->save();

            // Check for another active agreement

            $activeAgreement = $property->agreements()
                ->where('status', 'active')
                ->exists();

            // Check whether the property has been sold

            $completedSale = $property->agreements()
                ->where('type', 'sale')
                ->where('status', 'completed')
                ->exists();

            // Update property status

            if ($completedSale) {
                $property->status = 'sold';
            } elseif ($activeAgreement) {
                $property->status = 'rented';
            } else {
                $property->status = 'available';
            }

            $property->save();
        });

        return redirect()->route('agreements.index');
    }
}
