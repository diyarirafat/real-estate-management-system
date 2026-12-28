<?php

namespace App\Http\Requests;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user instanceof User) {
            return false;
        }

        return $user->hasPermission('agreements.create')
            && Branch::accessibleTo($user)->exists();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        $allowedBranches = Branch::accessibleTo($user)
            ->pluck('id')
            ->all();

        $type = $this->string('type')->toString();

        return [

            'property_id' => [
                'required',
                'integer',

                Rule::exists('properties', 'id')
                    ->where(function (Builder $query) use ($allowedBranches, $type) {
                        $query->whereIn('branch_id', $allowedBranches)
                            ->where('status', 'available')
                            ->where('purpose', $type);
                    }),
            ],

            'customer_id' => [
                'required',
                'integer',
                'exists:customers,id',
            ],

            'type' => 'required|in:sale,rent',

            'amount' => 'required|numeric|gt:0|decimal:0,2|max:9999999999999.99',

            'agreement_date' => 'required|date_format:Y-m-d',

            'start_date' => [
                'required_if:type,rent',
                'prohibited_if:type,sale',
                'nullable',
                'date_format:Y-m-d',
            ],

            'end_date' => [
                'required_if:type,rent',
                'prohibited_if:type,sale',
                'nullable',
                'date_format:Y-m-d',
                'after:start_date',
            ],

            'notes' => 'nullable|string|max:5000',

            'status' => 'prohibited',

            'user_id' => 'prohibited',
        ];
    }
}
