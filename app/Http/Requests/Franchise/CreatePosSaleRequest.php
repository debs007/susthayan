<?php

namespace App\Http\Requests\Franchise;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CreatePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            // Optional discount on that medicine: a percentage, or rupees
            // off the whole line. Range-checked against the line itself
            // in LinePricing.
            'items.*.discount_type' => ['nullable', 'in:percent,amount'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['required', 'in:cash,upi,card'],
            'customer_id' => ['nullable', 'integer', 'exists:users,id'],
            'walk_in_name' => ['nullable', 'string', 'max:255'],
            'walk_in_phone' => ['nullable', 'string', 'max:15'],
            'prescription_note' => ['nullable', 'string', 'max:255'],
            // Checkout customer lookup: an existing account by number, or
            // a new one made from these details. All optional, so older
            // clients (the staff app) keep working unchanged.
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['items.*.discount_value' => 'discount', 'items.*.quantity' => 'quantity'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $customerId = $this->input('customer_id');
            $isCustomer = $customerId && User::where('id', $customerId)
                ->whereHas('roles', fn ($query) => $query->where('name', 'Customer'))
                ->exists();

            if ($customerId && ! $isCustomer) {
                $validator->errors()->add('customer_id', 'That account is not a customer.');
            }
        });
    }
}
