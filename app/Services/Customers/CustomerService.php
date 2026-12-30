<?php

namespace App\Services\Customers;

use App\Models\Address;
use App\Models\User;
use App\Traits\AssignsRoleAcrossGuards;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customers created by staff on someone's behalf - at a POS counter, from
 * the admin Customers page, while taking a phone order, or by Claude.
 *
 * Accounts are keyed by mobile number, exactly like the app and website
 * OTP login: when that customer later logs in with the same number they
 * land in this same account, with these orders already in their history.
 */
class CustomerService
{
    use AssignsRoleAcrossGuards;

    /**
     * Indian mobile numbers as stored in users.mobile: 10 digits, no
     * country code. Accepts "+91 98300 12345", "098300-12345", etc.
     */
    public static function normalizeMobile(?string $input): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $input);

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }

    /** The account with this mobile number, whether or not it's a customer yet. */
    public function findByMobile(?string $mobile): ?User
    {
        $mobile = self::normalizeMobile($mobile);

        return $mobile ? User::where('mobile', $mobile)->first() : null;
    }

    /**
     * The existing account for this number (made a customer if it was only
     * a staff account - roles are additive, same as OTP login), or a new
     * customer account when there is none.
     *
     * @param  array{name?: ?string, email?: ?string, gender?: ?string, dob?: ?string}  $details
     * @return array{0: User, 1: bool} the customer, and whether it was just created
     */
    public function findOrCreate(string $mobile, array $details = []): array
    {
        $normalized = self::normalizeMobile($mobile);

        if (! $normalized) {
            throw ValidationException::withMessages(['mobile' => 'Enter a valid 10-digit Indian mobile number.']);
        }

        if ($existing = User::where('mobile', $normalized)->first()) {
            if (! $existing->is_active) {
                throw ValidationException::withMessages(['mobile' => 'The account with this number has been disabled.']);
            }

            $this->ensureCustomerRole($existing);

            return [$existing, false];
        }

        return [$this->create(['mobile' => $normalized] + $details), true];
    }

    /**
     * @param  array{mobile: string, name?: ?string, email?: ?string, gender?: ?string, dob?: ?string}  $data
     * @param  array{label?: ?string, line1: string, line2?: ?string, city: string, state: string, pincode: string}|null  $address
     */
    public function create(array $data, ?array $address = null): User
    {
        $mobile = self::normalizeMobile($data['mobile'] ?? null);
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? '')) ?: null;

        $errors = [];

        if (! $mobile) {
            $errors['mobile'] = 'Enter a valid 10-digit Indian mobile number.';
        } elseif (User::withTrashed()->where('mobile', $mobile)->exists()) {
            $errors['mobile'] = 'An account with this mobile number already exists.';
        }

        if ($name === '') {
            $errors['name'] = "Enter the customer's name.";
        }

        if ($email !== null && User::withTrashed()->where('email', $email)->exists()) {
            $errors['email'] = 'Another account already uses this email.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($mobile, $name, $email, $data, $address) {
            $user = User::create([
                'name' => $name,
                'mobile' => $mobile,
                'email' => $email,
                'gender' => $data['gender'] ?? null,
                'dob' => $data['dob'] ?? null,
                'is_active' => true,
            ]);

            // Not OTP-verified - mobile_verified_at is set the first time
            // they log in themselves.
            $this->assignRoleAcrossGuards($user, 'Customer');

            if ($address) {
                $this->addAddress($user, $address, default: true);
            }

            return $user;
        });
    }

    public function ensureCustomerRole(User $user): void
    {
        if (! $user->hasRole('Customer')) {
            $this->assignRoleAcrossGuards($user, 'Customer');
        }
    }

    /**
     * @param  array{label?: ?string, line1: string, line2?: ?string, city: string, state: string, pincode: string, latitude?: ?float, longitude?: ?float}  $address
     */
    public function addAddress(User $user, array $address, bool $default = false): Address
    {
        $isFirst = ! $user->addresses()->exists();

        if ($default && ! $isFirst) {
            $user->addresses()->update(['is_default' => false]);
        }

        return $user->addresses()->create([
            'label' => trim((string) ($address['label'] ?? '')) ?: 'Home',
            'line1' => trim($address['line1']),
            'line2' => trim((string) ($address['line2'] ?? '')) ?: null,
            'city' => trim($address['city']),
            'state' => trim($address['state']),
            'pincode' => trim($address['pincode']),
            'latitude' => $address['latitude'] ?? null,
            'longitude' => $address['longitude'] ?? null,
            'is_default' => $default || $isFirst,
        ]);
    }

    /** What the POS / order screens show once a number matches an account. */
    public function summary(User $user, ?int $franchiseId = null): array
    {
        $orders = $user->orders();

        return [
            'id' => $user->id,
            'name' => $user->name,
            'mobile' => $user->mobile,
            'email' => $user->email,
            'is_customer' => $user->hasRole('Customer'),
            'orders_count' => (clone $orders)->count(),
            'orders_here' => $franchiseId ? (clone $orders)->where('franchise_id', $franchiseId)->count() : null,
            'last_order_at' => (clone $orders)->latest()->value('created_at')?->format('d M Y'),
            'joined' => $user->created_at?->format('d M Y'),
        ];
    }
}
