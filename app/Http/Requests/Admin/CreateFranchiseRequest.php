<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesServicePincodes;
use Illuminate\Foundation\Http\FormRequest;

class CreateFranchiseRequest extends FormRequest
{
    use ValidatesServicePincodes;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            ...$this->servicePincodeRules(null),
            'name' => ['required', 'string', 'max:255'],
            // The head office is created once by migration, never from a form.
            'type' => ['sometimes', 'in:standard,super'],
            'gstin' => ['nullable', 'string', 'max:15'],
            'drug_license_number' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:15'],
            'email' => ['nullable', 'email', 'max:255'],
            'commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
