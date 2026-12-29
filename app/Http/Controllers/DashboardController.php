<?php

namespace App\Http\Controllers;

use App\Models\Agreement;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $branches = Branch::accessibleTo($user)->select('id');
        $properties = Property::query()->whereIn('branch_id', $branches);
        $stats = [];

        if ($user->hasPermission('properties.view')) {
            $stats['properties'] = (clone $properties)->count();
            $stats['available'] = (clone $properties)->where('status', 'available')->count();
        }

        // Customers are shared across offices.
        if ($user->hasPermission('customers.manage')) {
            $stats['customers'] = Customer::query()->count();
        }

        if ($user->hasPermission('agreements.create')) {
            $stats['agreements'] = Agreement::query()
                ->whereIn('property_id', (clone $properties)->select('id'))
                ->count();
        }

        if ($user->hasPermission('finance.view')) {
            $totals = Transaction::query()
                ->whereIn('branch_id', $branches)
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income")
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expenses")
                ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE -amount END), 0) AS profit")
                ->firstOrFail();

            foreach (['income', 'expenses', 'profit'] as $key) {
                $stats[$key] = (string) $totals->getAttribute($key);
            }
        }

        return Inertia::render('dashboard', ['stats' => $stats]);
    }
}
