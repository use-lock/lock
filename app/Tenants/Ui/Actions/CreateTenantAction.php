<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Actions;

use App\Admin\Enums\ManagementScope;
use App\Auth\Models\User;
use App\Tenants\Actions\CreateTenant;
use App\Tenants\Data\CreateTenantData;
use App\Tenants\Ui\Concerns\BuildsTenantFields;
use App\Tenants\Ui\Concerns\ResolvesTenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Lattice\Actions\ActionDefinition;
use Lattice\Actions\ActionResult;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsAction;
use Lattice\Form\Components\TextInput;
use Lattice\Form\FormData;
use Lattice\Ui\Enums\Variant;
use Spatie\LaravelData\Optional;

#[AsAction('admin.tenants.create', can: ManagementScope::TenantsWrite)]
final class CreateTenantAction extends ActionDefinition
{
    use BuildsTenantFields;
    use ResolvesTenant;

    public function __construct(private readonly CreateTenant $createTenant) {}

    public function definition(Action $action): Action
    {
        $realm = $this->realm();

        return $action
            ->label(__('tenants.create.label'))
            ->form([
                ...$this->tenantFields(null),
                TextInput::make('owner', __('tenants.fields.owner.label'))
                    ->helperText(__('tenants.fields.owner.help-text'))
                    ->rules(['nullable', 'string', 'email', Rule::exists(User::class, 'email')->where('realm_id', $realm->id)]),
            ]);
    }

    #[\Override]
    public function authorize(Request $request): bool
    {
        return $this->realm()->hasTenancy();
    }

    public function handle(FormData $data): ActionResult
    {
        $realm = $this->realm();
        $slug = trim((string) $data->get('slug', ''));
        $owner = trim((string) $data->get('owner', ''));

        $tenant = $this->createTenant->fromData($realm, new CreateTenantData(
            name: trim((string) $data->get('name')),
            slug: $slug === '' ? new Optional : $slug,
            owner: $owner === '' ? new Optional : $realm->users()->where('email', $owner)->sole()->id,
        ));

        return ActionResult::success()
            ->toast(__('tenants.created'), Variant::Success)
            ->toRoute('admin.realms.tenants.show', ['realm' => $realm->slug, 'tenant' => $tenant->id]);
    }
}
