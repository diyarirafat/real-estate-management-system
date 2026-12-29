<?php

namespace App\Http\Requests;

use App\Models\Agreement;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        $agreement = $this->route('agreement');

        if (! $user instanceof User) {
            return false;
        }

        if (! $agreement instanceof Agreement) {
            return false;
        }

        if (! $user->hasPermission('agreements.manage')) {
            return false;
        }

        if ($agreement->status !== 'active') {
            return false;
        }

        $property = $agreement->property;

        if (! $property) {
            return false;
        }

        return Branch::accessibleTo($user)
            ->whereKey($property->branch_id)
            ->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Agreement $agreement */
        $agreement = $this->route('agreement');

        $rules = [

            'customer_id' => [
                'required',
                'integer',
                'exists:customers,id',
            ],

            'amount' => 'required|numeric|gt:0|decimal:0,2|max:9999999999999.99',

            'agreement_date' => 'required|date_format:Y-m-d',

            'notes' => 'nullable|string|max:5000',

            'property_id' => 'prohibited',

            'type' => 'prohibited',

            'status' => 'prohibited',

            'user_id' => 'prohibited',
        ];

        if ($agreement->type === 'rent') {
            $rules['start_date'] = [
                'required',
                'date_format:Y-m-d',
            ];

            $rules['end_date'] = [
                'required',
                'date_format:Y-m-d',
                'after:start_date',
            ];
        } else {
            $rules['start_date'] = 'prohibited';
            $rules['end_date'] = 'prohibited';
        }

        return $rules;
    }
}
