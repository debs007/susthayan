<?php

namespace App\Mcp\Tools\People;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Traits\AssignsRoleAcrossGuards;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Adds a staff or admin account (Pharmacist, Franchise Staff, Franchise Owner, Delivery Agent, Accountant, Super Admin) - same as Users > Add user. Franchise roles need franchise_id. A one-time password is generated and returned once: tell the user to share it with the person securely. Adding a Super Admin gives that person full control - confirm first.')]
class CreateStaffUser extends AdminTool
{
    use AssignsRoleAcrossGuards;

    protected bool $writes = true;

    public const ROLES = ['Pharmacist', 'Franchise Staff', 'Franchise Owner', 'Delivery Agent', 'Super Admin', 'Accountant'];
    public const FRANCHISE_ROLES = ['Franchise Owner', 'Franchise Staff', 'Pharmacist', 'Delivery Agent'];

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required(),
            'mobile' => $schema->string()->description('10 digits, starting 6-9.')->required(),
            'email' => $schema->string(),
            'role' => $schema->string()->enum(self::ROLES)->required(),
            'franchise_id' => $schema->integer()->description('Required for franchise roles.'),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(self::ROLES)],
            'franchise_id' => [Rule::requiredIf(fn () => in_array($request->get('role'), self::FRANCHISE_ROLES, true)), 'nullable', 'integer', 'exists:franchises,id'],
        ]);

        $password = Str::password(14, symbols: false);
        $isSuperAdmin = $data['role'] === 'Super Admin';

        $user = User::create([
            'name' => $data['name'],
            'mobile' => $data['mobile'],
            'email' => $data['email'] ?? null,
            'password' => Hash::make($password),
            'franchise_id' => in_array($data['role'], self::FRANCHISE_ROLES, true) ? $data['franchise_id'] : null,
            'two_factor_enabled' => $isSuperAdmin,
            'is_active' => true,
            'mobile_verified_at' => now(),
        ]);

        $this->assignRoleAcrossGuards($user, $data['role']);

        return $this->json([
            'user_id' => $user->id,
            'name' => $user->name,
            'role' => $data['role'],
            'login' => route('login'),
            'one_time_password' => $password,
            'note' => 'Shown only now. They should change it after first login (Forgot password works by OTP to their mobile).',
        ]);
    }
}
