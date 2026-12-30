<?php

namespace App\Mcp\Tools\Customers;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Services\Customers\CustomerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a customer account (keyed by mobile number - when they log in to the app or website with it, they land in this account). Optionally with a delivery address, or adds an address to an existing customer when the number is already registered and add_address_if_exists is true.')]
class CreateCustomer extends AdminTool
{
    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'mobile' => $schema->string()->description('10-digit Indian mobile.')->required(),
            'email' => $schema->string(),
            'gender' => $schema->string()->enum(['male', 'female', 'other']),
            'dob' => $schema->string()->description('YYYY-MM-DD'),
            'address' => $schema->object([
                'label' => $schema->string(),
                'line1' => $schema->string()->required(),
                'line2' => $schema->string(),
                'city' => $schema->string()->required(),
                'state' => $schema->string()->required(),
                'pincode' => $schema->string()->description('6 digits')->required(),
            ])->description('Optional delivery address.'),
            'add_address_if_exists' => $schema->boolean()->description('If the number already has an account, add the address to it instead of failing.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'in:male,female,other'],
            'dob' => ['nullable', 'date', 'before:today'],
            'address' => ['nullable', 'array'],
            'address.line1' => ['required_with:address', 'string', 'max:255'],
            'address.city' => ['required_with:address', 'string', 'max:100'],
            'address.state' => ['required_with:address', 'string', 'max:100'],
            'address.pincode' => ['required_with:address', 'digits:6'],
        ]);

        $customers = app(CustomerService::class);

        if ($request->get('add_address_if_exists') && ($existing = $customers->findByMobile($data['mobile']))) {
            $customers->ensureCustomerRole($existing);
            $address = ! empty($data['address']) ? $customers->addAddress($existing, $data['address']) : null;

            return $this->json(['created' => false, 'existing_customer' => $customers->summary($existing), 'address_added' => $address?->only(['id', 'line1', 'city', 'pincode'])]);
        }

        $user = $customers->create($data, $data['address'] ?? null);

        return $this->json([
            'created' => true,
            'customer' => $customers->summary($user),
            'addresses' => $user->addresses()->get(['id', 'label', 'line1', 'city', 'pincode', 'is_default']),
            'portal_url' => route('admin.customers.show', $user),
        ]);
    }
}
