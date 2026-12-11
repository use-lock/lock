<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Tenants\Actions\UpdateTenant;
use App\Tenants\Data\UpdateTenantData;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Concerns\BuildsTenantFields;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use App\Tenants\Ui\Tables\TenantsTable;
use Illuminate\Http\Request;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Form\FormData;
use Lattice\Ui\Enums\Emphasis;
use Lattice\Ui\Enums\HttpMethod;
use Lattice\Ui\Enums\Variant;

#[AsAction('admin.tenants.update', can: ManagementScope::TenantsWrite)]
final class UpdateTenantAction extends ActionDefinition
{
    use BuildsTenantFields;
    use ResolvesTenant;

    public function __construct(private readonly UpdateTenant $updateTenant) {}

    public function definition(Action $action): Action
    {
        return $action
            ->label(__('tenants.edit.label'))
            ->method(HttpMethod::Patch)
            ->emphasis(Emphasis::Ghost)
            ->form($this->tenantFields($this->tenant()));
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->tenantOrNull() instanceof Tenant;
    }

    public function handle(FormData $data): ActionResult
    {
        $this->updateTenant->handle($this->tenant(), new UpdateTenantData(
            name: trim((string) $data->get('name')),
            slug: trim((string) $data->get('slug')),
        ));

        return ActionResult::success()
            ->toast(__('tenants.updated'), Variant::Success)
            ->reloadComponent(TenantsTable::ID)
            ->reloadPage();
    }
}
