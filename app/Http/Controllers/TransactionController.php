<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransactionRequest;
use App\Models\Branch;
use App\Models\Transaction;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class TransactionController extends Controller
{
    // 1. INDEX - Display transactions and financial summary

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        // Get accessible branches

        $branches = Branch::accessibleTo($user)
            ->select('id');

        // Get transactions from accessible branches

        $transactions = Transaction::with('branch:id,name')
            ->whereIn('branch_id', $branches)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        // Calculate total income and expenses

        $totalIncome = BigDecimal::of('0.00');
        $totalExpenses = BigDecimal::of('0.00');

        foreach ($transactions as $transaction) {
            if ($transaction->type === 'income') {
                $totalIncome = $totalIncome->plus(
                    (string) $transaction->amount
                );
            }

            if ($transaction->type === 'expense') {
                $totalExpenses = $totalExpenses->plus(
                    (string) $transaction->amount
                );
            }
        }

        // Calculate net profit

        $profit = $totalIncome->minus($totalExpenses);

        // Check if the user can create transactions

        $canCreate = $user->hasPermission('finance.manage')
            && $branches->exists();

        return Inertia::render('transactions/index', [
            'transactions' => $transactions,
            'totalIncome' => (string) $totalIncome,
            'totalExpenses' => (string) $totalExpenses,
            'profit' => (string) $profit,
            'canCreate' => $canCreate,
        ]);
    }

    // 2. CREATE - Display the transaction form

    public function create(Request $request): InertiaResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(Response::HTTP_FORBIDDEN);
        }

        // Get accessible branches

        $branches = Branch::accessibleTo($user)
            ->orderBy('name')
            ->get(['id', 'name']);

        if ($branches->isEmpty()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return Inertia::render('transactions/create', [
            'branches' => $branches,
        ]);
    }

    // 3. STORE - Save a new transaction

    public function store(
        StoreTransactionRequest $request
    ): RedirectResponse {
        $data = $request->validated();

        $transaction = new Transaction;

        $transaction->branch_id = $data['branch_id'];
        $transaction->type = $data['type'];
        $transaction->amount = $data['amount'];
        $transaction->description = $data['description'];
        $transaction->transaction_date = $data['transaction_date'];

        $transaction->save();

        return redirect()->route('transactions.index');
    }
}
