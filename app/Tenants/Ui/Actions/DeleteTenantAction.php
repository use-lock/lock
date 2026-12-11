<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Tenants\Actions\DeleteTenant;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use Illuminate\Http\Request;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Ui\Enums\Emphasis;
use Lattice\Ui\Enums\HttpMethod;
use Lattice\Ui\Enums\Variant;

#[AsAction('admin.tenants.delete', can: ManagementScope::TenantsWrite)]
final class DeleteTenantAction extends ActionDefinition
{
    use ResolvesTenant;

    public function __construct(private readonly DeleteTenant $deleteTenant) {}

    public function definition(Action $action): Action
    {
        return $action
            ->label(__('tenants.delete.label'))
            ->method(HttpMethod::Delete)
            ->variant(Variant::Danger)
            ->emphasis(Emphasis::Ghost)
            ->confirm(__('tenants.delete.confirm.title'), __('tenants.delete.confirm.description'));
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->tenantOrNull() instanceof Tenant;
    }

    public function handle(Request $request): ActionResult
    {
        $realm = $this->realm();

        $this->deleteTenant->handle($this->tenant());

        return ActionResult::success()
            ->toast(__('tenants.deleted'), Variant::Success)
            ->toRoute('admin.realms.tenants', ['realm' => $realm->slug]);
    }
}
