<?php

namespace App\Mcp\Tools\People;

use App\Mcp\Tools\AdminTool;
use App\Models\User;
use App\Traits\AssignsRoleAcrossGuards;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use RuntimeException;

#[IsDestructive]
#[Description('Changes a staff member\'s role (and franchise, for franchise roles) - same as Users > Change role. Customer accounts aren\'t changed here. Promoting to or demoting a Super Admin changes who controls the whole system: confirm with the user, then pass confirm: true.')]
class SetUserRole extends AdminTool
{
    use AssignsRoleAcrossGuards;

    protected bool $writes = true;

    public function schema(JsonSchema $schema): array
    {
        return [
            'user_id' => $schema->integer()->required(),
            'role' => $schema->string()->enum(CreateStaffUser::ROLES)->required(),
            'franchise_id' => $schema->integer(),
            'confirm' => $schema->boolean()->description('Must be true, after the user agreed.')->required(),
        ];
    }

    protected function perform(Request $request, User $admin): Response
    {
        if ($request->get('confirm') !== true) {
            throw new RuntimeException('Not changed: confirm the role change with the user, then call again with confirm: true.');
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            'role' => ['required', Rule::in(CreateStaffUser::ROLES)],
            'franchise_id' => [Rule::requiredIf(fn () => in_array($request->get('role'), CreateStaffUser::FRANCHISE_ROLES, true)), 'nullable', 'integer', 'exists:franchises,id'],
        ]);

        $user = User::findOrFail($data['user_id']);

        if ($user->hasRole('Customer') && $user->roles->where('name', '!=', 'Customer')->isEmpty()) {
            throw new RuntimeException("{$user->name} is a customer account - staff roles are given to staff accounts (create_staff_user).");
        }

        if ($user->is($admin) && $data['role'] !== 'Super Admin') {
            throw new RuntimeException('You can\'t remove your own Super Admin role through Claude.');
        }

        $before = $user->roles->pluck('name')->unique()->values();
        $this->syncRoleAcrossGuards($user, $data['role']);
        $user->update(['franchise_id' => in_array($data['role'], CreateStaffUser::FRANCHISE_ROLES, true) ? $data['franchise_id'] : null]);

        return $this->json(['user_id' => $user->id, 'name' => $user->name, 'roles_before' => $before, 'role_now' => $data['role'], 'franchise_id' => $user->fresh()->franchise_id]);
    }
}
