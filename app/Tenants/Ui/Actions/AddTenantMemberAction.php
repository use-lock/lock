<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Auth\Models\User;
use App\Roles\Models\Role;
use App\Tenants\Actions\UpdateMembership;
use App\Tenants\Data\UpdateMembershipData;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use App\Tenants\Ui\Tables\TenantMembersTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Form\Components\CheckboxGroup;
use Lattice\Form\Components\TextInput;
use Lattice\Form\FormData;
use Lattice\Ui\Enums\Variant;

#[AsAction('admin.tenant-members.add', can: ManagementScope::TenantsWrite)]
final class AddTenantMemberAction extends ActionDefinition
{
    use ResolvesTenant;

    public function __construct(private readonly UpdateMembership $updateMembership) {}

    public function definition(Action $action): Action
    {
        $tenant = $this->tenant();
        $roles = $this->assignableRoles($tenant);

        return $action
            ->label(__('tenants.members.add.label'))
            ->form([
                TextInput::make('email', __('tenants.fields.member.label'))
                    ->required()
                    ->helperText(__('tenants.fields.member.help-text'))
                    ->rules(['string', 'email', Rule::exists(User::class, 'email')->where('realm_id', $tenant->realm_id)]),
                CheckboxGroup::make('role_ids', __('tenants.fields.roles.label'))
                    ->options($roles->map(fn (Role $role) => CheckboxGroup::option($role->name, $role->id))->all())
                    ->rules(['array', Rule::in($roles->modelKeys())]),
            ]);
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->tenantOrNull() instanceof Tenant;
    }

    public function handle(FormData $data): ActionResult
    {
        $tenant = $this->tenant();
        $user = $tenant->realm->users()->where('email', trim((string) $data->get('email')))->sole();

        $this->updateMembership->handle($tenant, $user, new UpdateMembershipData(
            roles: array_values(array_map(strval(...), (array) $data->get('role_ids', []))),
        ));

        return ActionResult::success()
            ->toast(__('tenants.members.added'), Variant::Success)
            ->reloadComponent(TenantMembersTable::ID);
    }
}
