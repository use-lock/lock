<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Tables;

use App\Admin\Enums\ManagementScope;
use App\Realms\Models\Realm;
use App\Shared\Ui\Components\ActionBar;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Actions\RemoveTenantMemberAction;
use App\Tenants\Ui\Actions\UpdateTenantMemberAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lattice\Actions\Components\Action;
use Lattice\Core\Enums\ColorName;
use Lattice\Table\Attributes\AsTable;
use Lattice\Table\Columns\NumberColumn;
use Lattice\Table\Columns\StackColumn;
use Lattice\Table\Columns\TextColumn;
use Lattice\Table\Sources\Eloquent\EloquentTableDefinition;
use Lattice\Table\TableQuery;
use Lattice\Ui\Components\Text;
use Lattice\Ui\Enums\ColumnWidth;
use Lattice\Ui\Enums\Size;

/**
 * @extends EloquentTableDefinition<Membership>
 */
#[AsTable(self::ID, can: ManagementScope::TenantsRead)]
final class TenantMembersTable extends EloquentTableDefinition
{
    public const string ID = 'admin.tenant-members';

    /**
     * @return Builder<Membership>
     */
    public function builder(TableQuery $query): Builder
    {
        $realm = $this->contextModel('realm', Realm::class);
        $tenant = $this->contextModel('tenant', Tenant::class);

        abort_unless($tenant->realm_id === $realm->id, 404);

        $builder = $tenant->memberships()->getQuery()
            ->join('users', 'users.id', '=', 'tenant_members.user_id')
            ->select('tenant_members.*', 'users.name', 'users.email', 'tenant_members.created_at as joined_at')
            ->withCount('roles');

        if ($query->sorts === []) {
            $builder->orderBy('users.email');
        }

        return $builder;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->searchable()->visible(false),
            TextColumn::make('email')->searchable()->visible(false),
            StackColumn::make('member')
                ->label(__('tenants.columns.member'))
                ->width(ColumnWidth::Lg)
                ->schema([
                    Text::bound('name'),
                    Text::bound('email')->color(ColorName::Muted)->size(Size::Sm),
                ]),
            NumberColumn::make('roles_count')->label(__('tenants.columns.roles'))->decimals(0),
            TextColumn::make('joined_at')->label(__('tenants.columns.joined'))->date()->sortable(),
        ];
    }

    public function emptyLabel(): string
    {
        return __('tenants.detail.members.empty');
    }

    public function actions(array $row): array
    {
        if (! Gate::allows(ManagementScope::TenantsWrite)) {
            return [];
        }

        $context = ['membership' => $row['id']];

        return array_filter([ActionBar::menu('admin.tenant-members.row-actions', [
            Action::use(UpdateTenantMemberAction::class, $context),
            Action::use(RemoveTenantMemberAction::class, $context),
        ])]);
    }
}
