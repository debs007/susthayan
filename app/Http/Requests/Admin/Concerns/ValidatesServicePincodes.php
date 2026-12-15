<?php

namespace App\Http\Requests\Admin\Concerns;

use Illuminate\Validation\Rule;

/**
 * Shared by CreateFranchiseRequest and UpdateFranchiseRequest. Accepts
 * service_pincodes as an array (the admin form's chip input) or as one
 * comma/space separated string (handy for API callers).
 */
trait ValidatesServicePincodes
{
    protected function prepareForValidation(): void
    {
        $value = $this->input('service_pincodes');

        if (is_string($value)) {
            $this->merge([
                'service_pincodes' => preg_split('/[\s,]+/', $value, -1, PREG_SPLIT_NO_EMPTY),
            ]);
        }
    }

    protected function servicePincodeRules(?int $ignoreFranchiseId): array
    {
        $unique = Rule::unique('franchise_service_pincodes', 'pincode');

        if ($ignoreFranchiseId) {
            $unique->where(fn ($query) => $query->where('franchise_id', '!=', $ignoreFranchiseId));
        }

        return [
            'service_pincodes' => ['sometimes', 'array', 'max:500'],
            'service_pincodes.*' => ['string', 'regex:/^\d{6}$/', 'distinct', $unique],
        ];
    }

    public function messages(): array
    {
        return [
            'service_pincodes.*.regex' => 'Pincode ":input" must be exactly 6 digits.',
            'service_pincodes.*.distinct' => 'Pincode ":input" is listed more than once.',
            'service_pincodes.*.unique' => 'Pincode ":input" is already served by another franchise.',
        ];
    }
}
