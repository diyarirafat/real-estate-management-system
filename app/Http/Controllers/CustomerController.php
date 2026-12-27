<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    // 1. INDEX - Display and search customers

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString();

        $query = Customer::query();

        if ($search !== '') {
            $query->where(function ($customers) use ($search) {
                $customers->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $customers = $query->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'phone', 'address']);

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'search' => $search,
            'canDelete' => $this->canDelete($request),
        ]);
    }

    // 2. CREATE - Display the creation form

    public function create(): Response
    {
        return Inertia::render('customers/create');
    }

    // 3. STORE - Save a new customer

    public function store(CustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $customer = new Customer;

        $customer->name = $data['name'];
        $customer->phone = $data['phone'];
        $customer->address = $data['address'] ?? null;

        $customer->save();

        return redirect()->route('customers.index');
    }

    // 4. SHOW - Display a specific customer

    public function show(Customer $customer): Response
    {
        return Inertia::render('customers/show', [
            'customer' => $customer->only([
                'id',
                'name',
                'phone',
                'address',
            ]),

            'agreementCount' => $customer->agreements()->count(),
        ]);
    }

    // 5. EDIT - Display the editing form

    public function edit(Customer $customer): Response
    {
        return Inertia::render('customers/edit', [
            'customer' => $customer->only([
                'id',
                'name',
                'phone',
                'address',
            ]),
        ]);
    }

    // 6. UPDATE - Update an existing customer

    public function update(
        CustomerRequest $request,
        Customer $customer
    ): RedirectResponse {
        $data = $request->validated();

        $customer->name = $data['name'];
        $customer->phone = $data['phone'];

        if (array_key_exists('address', $data)) {
            $customer->address = $data['address'];
        }

        $customer->save();

        return redirect()->route('customers.index');
    }

    // 7. DESTROY - Delete a customer

    public function destroy(
        Request $request,
        Customer $customer
    ): RedirectResponse {
        if (! $this->canDelete($request)) {
            abort(403);
        }

        if ($customer->agreements()->exists()) {
            return back()->withErrors([
                'customer' => 'Cannot delete a customer with linked agreements.',
            ]);
        }

        $customer->delete();

        return back();
    }

    // Check customer deletion permission

    private function canDelete(Request $request): bool
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return false;
        }

        $role = $user->role()->value('name');

        return in_array($role, [
            'Owner',
            'Admin',
            'Branch Manager',
        ], true);
    }
}
