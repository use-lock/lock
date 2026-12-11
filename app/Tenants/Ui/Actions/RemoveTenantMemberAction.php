<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Tenants\Actions\RemoveMembership;
use App\Tenants\Models\Membership;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use App\Tenants\Ui\Tables\TenantMembersTable;
use Illuminate\Http\Request;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Ui\Enums\Emphasis;
use Lattice\Ui\Enums\HttpMethod;
use Lattice\Ui\Enums\Variant;

#[AsAction('admin.tenant-members.remove', can: ManagementScope::TenantsWrite)]
final class RemoveTenantMemberAction extends ActionDefinition
{
    use ResolvesTenant;

    public function __construct(private readonly RemoveMembership $removeMembership) {}

    public function definition(Action $action): Action
    {
        return $action
            ->label(__('tenants.members.remove.label'))
            ->method(HttpMethod::Delete)
            ->variant(Variant::Danger)
            ->emphasis(Emphasis::Ghost)
            ->confirm(__('tenants.members.remove.confirm.title'), __('tenants.members.remove.confirm.description'));
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->membershipOrNull() instanceof Membership;
    }

    public function handle(Request $request): ActionResult
    {
        $this->removeMembership->handle($this->membership());

        return ActionResult::success()
            ->toast(__('tenants.members.removed'), Variant::Success)
            ->reloadComponent(TenantMembersTable::ID);
    }
}
