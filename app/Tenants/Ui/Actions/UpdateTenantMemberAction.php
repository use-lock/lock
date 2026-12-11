<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Roles\Models\Role;
use App\Tenants\Actions\UpdateMembership;
use App\Tenants\Data\UpdateMembershipData;
use App\Tenants\Models\Membership;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use App\Tenants\Ui\Tables\TenantMembersTable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Form\Components\CheckboxGroup;
use Lattice\Form\FormData;
use Lattice\Ui\Enums\Emphasis;
use Lattice\Ui\Enums\HttpMethod;
use Lattice\Ui\Enums\Variant;

#[AsAction('admin.tenant-members.update', can: ManagementScope::TenantsWrite)]
final class UpdateTenantMemberAction extends ActionDefinition
{
    use ResolvesTenant;

    public function __construct(private readonly UpdateMembership $updateMembership) {}

    public function definition(Action $action): Action
    {
        $membership = $this->membership();
        $roles = $this->assignableRoles($membership->tenant);

        return $action
            ->label(__('tenants.members.edit.label'))
            ->method(HttpMethod::Patch)
            ->emphasis(Emphasis::Ghost)
            ->form([
                CheckboxGroup::make('role_ids', __('tenants.fields.roles.label'))
                    ->options($roles->map(fn (Role $role) => CheckboxGroup::option($role->name, $role->id))->all())
                    ->value($membership->roles()->pluck('roles.id')->all(), editable: true)
                    ->rules(['array', Rule::in($roles->modelKeys())]),
            ]);
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->membershipOrNull() instanceof Membership;
    }

    public function handle(FormData $data): ActionResult
    {
        $membership = $this->membership();

        $this->updateMembership->handle($membership->tenant, $membership->user, new UpdateMembershipData(
            roles: array_values(array_map(strval(...), (array) $data->get('role_ids', []))),
        ));

        return ActionResult::success()
            ->toast(__('tenants.members.updated'), Variant::Success)
            ->reloadComponent(TenantMembersTable::ID);
    }
}
