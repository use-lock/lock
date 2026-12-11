<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Pages;

use App\Admin\Enums\ManagementScope;
use App\Realms\Models\Realm;
use App\Shared\Ui\Components\ActionBar;
use App\Shared\Ui\Pages\AdminPage;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Actions\AddTenantMemberAction;
use App\Tenants\Ui\Actions\DeleteTenantAction;
use App\Tenants\Ui\Actions\UpdateTenantAction;
use App\Tenants\Ui\Tables\TenantMembersTable;
use Lattice\Actions\Components\Action;
use Lattice\Core\Attributes\AsPage;
use Lattice\Core\Breadcrumb;
use Lattice\Table\Components\Table;
use Lattice\Ui\Components\Card;
use Lattice\Ui\Components\DescriptionList;
use Lattice\Ui\Components\Entries\ComponentEntry;
use Lattice\Ui\Components\Entries\TextEntry;
use Lattice\Ui\Components\Text;
use Lattice\Ui\Enums\Width;
use Lattice\Ui\PageSchema;

#[AsPage(route: '/admin/realms/{realm}/tenants/{tenant}', name: 'admin.realms.tenants.show', can: ManagementScope::TenantsRead)]
final class TenantDetailPage extends AdminPage
{
    public function render(PageSchema $schema, Realm $realm, Tenant $tenant): PageSchema
    {
        abort_unless($tenant->realm_id === $realm->id, 404);

        $schema->title($tenant->name)->breadcrumbs($this->realmBreadcrumbs(
            $realm,
            Breadcrumb::make(__('navigation.tenants'), route('admin.realms.tenants', ['realm' => $realm->slug], false)),
            Breadcrumb::make($tenant->name, route('admin.realms.tenants.show', ['realm' => $realm->slug, 'tenant' => $tenant->id], false)),
        ));

        return $schema->schema([
            $this->stack(
                key: 'admin-tenant-detail-page',
                heading: $tenant->name,
                description: __('tenants.detail.description', ['realm' => $realm->name]),
                headerActions: ActionBar::make(
                    primary: [Action::use(AddTenantMemberAction::class)],
                    overflow: [
                        Action::use(UpdateTenantAction::class),
                        Action::use(DeleteTenantAction::class),
                    ],
                    key: 'admin-tenant',
                ),
                schema: [
                    Card::make(__('tenants.detail.settings.heading'), __('tenants.detail.settings.subtitle'))->schema([
                        DescriptionList::make('tenant-settings')->bleed()->schema([
                            TextEntry::make('name', __('tenants.fields.name.label'), 'tenant-name')->value($tenant->name),
                            ComponentEntry::make('scope', __('tenants.detail.scope'), 'tenant-scope')
                                ->value(Text::make('tenant:'.$tenant->slug)->copyable()),
                            TextEntry::make('personal', __('tenants.columns.personal'), 'tenant-personal')
                                ->value($tenant->personal ? __('tenants.detail.yes') : __('tenants.detail.no')),
                        ]),
                    ]),
                    Card::make(__('tenants.detail.members.heading'))->schema([
                        Table::use(TenantMembersTable::class),
                    ]),
                ],
                width: Width::Large,
            ),
        ]);
    }
}
