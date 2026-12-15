<?php

namespace App\Http\Requests\Franchise;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreatePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Admin (head office) purchase orders go to super suppliers;
            // franchise ones to regular suppliers - never the other way.
            'supplier_id' => [
                'required', 'integer',
                Rule::exists('suppliers', 'id')->where('is_super', (bool) $this->user()?->hasAnyRole(['Super Admin', 'Accountant'])),
            ],
            'expected_date' => ['nullable', 'date', 'after_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.ordered_qty' => ['required', 'integer', 'min:1'],
            'items.*.expected_rate' => ['required', 'numeric', 'min:0'],
        ];
    }
}
