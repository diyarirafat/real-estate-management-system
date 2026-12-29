<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    // 1. Check if the user can record transactions

    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasPermission('finance.manage');
    }

    // 2. Validate transaction information

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        $branches = Branch::accessibleTo($user)
            ->pluck('id')
            ->all();

        return [
            'branch_id' => [
                'required',
                'integer',
                Rule::in($branches),
            ],

            'type' => [
                'required',
                'string',
                Rule::in(['income', 'expense']),
            ],

            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
                'max:9999999999999.99',
            ],

            'description' => [
                'required',
                'string',
                'max:255',
            ],

            'transaction_date' => [
                'required',
                'date_format:Y-m-d',
            ],
        ];
    }

    // 3. Custom validation messages

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'Please select a branch.',
            'branch_id.in' => 'You cannot access this branch.',

            'type.required' => 'Please select a transaction type.',
            'type.in' => 'Transaction type must be income or expense.',

            'amount.required' => 'Please enter the transaction amount.',
            'amount.numeric' => 'The amount must be a number.',
            'amount.gt' => 'The amount must be greater than zero.',
            'amount.decimal' => 'The amount cannot have more than two decimal places.',
            'amount.max' => 'The transaction amount is too large.',

            'description.required' => 'Please enter a description.',
            'description.max' => 'The description cannot exceed 255 characters.',

            'transaction_date.required' => 'Please select a transaction date.',
            'transaction_date.date_format' => 'Please enter a valid transaction date.',
        ];
    }
}
