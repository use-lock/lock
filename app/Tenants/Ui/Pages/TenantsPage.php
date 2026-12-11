<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Pages;

use App\Admin\Enums\ManagementScope;
use App\Realms\Models\Realm;
use App\Shared\Ui\Components\ActionBar;
use App\Shared\Ui\Pages\AdminPage;
use App\Tenants\Ui\Actions\CreateTenantAction;
use App\Tenants\Ui\Tables\TenantsTable;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsPage;
use Lattice\Core\Breadcrumb;
use Lattice\Table\Components\Table;
use Lattice\Ui\PageSchema;

#[AsPage(route: '/admin/realms/{realm}/tenants', name: 'admin.realms.tenants', can: ManagementScope::TenantsRead)]
final class TenantsPage extends AdminPage
{
    public function title(): string
    {
        return __('tenants.heading');
    }

    public function render(PageSchema $schema, Realm $realm): PageSchema
    {
        abort_unless($realm->hasTenancy(), 404);

        $schema->breadcrumbs($this->realmBreadcrumbs(
            $realm,
            Breadcrumb::make(__('navigation.tenants'), route('admin.realms.tenants', ['realm' => $realm->slug], false)),
        ));

        return $schema->schema([
            $this->stack(
                key: 'admin-realm-tenants-page',
                heading: __('tenants.heading'),
                description: __('tenants.description', ['realm' => $realm->name]),
                headerActions: ActionBar::make(primary: [
                    Action::use(CreateTenantAction::class),
                ]),
                schema: [
                    Table::use(TenantsTable::class),
                ],
            ),
        ]);
    }
}
