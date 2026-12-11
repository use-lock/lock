<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Tables;

use App\Admin\Enums\ManagementScope;
use App\Realms\Models\Realm;
use App\Shared\Ui\Components\ActionBar;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Actions\DeleteTenantAction;
use App\Tenants\Ui\Actions\UpdateTenantAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Lattice\Actions\Components\Action;
use Lattice\Table\Attributes\AsTable;
use Lattice\Table\Columns\BooleanColumn;
use Lattice\Table\Columns\NumberColumn;
use Lattice\Table\Columns\TextColumn;
use Lattice\Table\Components\RowClick;
use Lattice\Table\Sources\Eloquent\EloquentTableDefinition;
use Lattice\Table\TableQuery;

/**
 * @extends EloquentTableDefinition<Tenant>
 */
#[AsTable(self::ID, can: ManagementScope::TenantsRead)]
final class TenantsTable extends EloquentTableDefinition
{
    public const string ID = 'admin.tenants';

    /**
     * @return Builder<Tenant>
     */
    public function builder(TableQuery $query): Builder
    {
        $realm = $this->contextModel('realm', Realm::class);

        $builder = $realm->tenants()->getQuery()
            ->select('tenants.*')
            ->withCount('memberships');

        if ($query->sorts === []) {
            $builder->orderBy('name');
        }

        return $builder;
    }

    public function columns(): array
    {
        return [
            TextColumn::make('name')->label(__('tenants.columns.name'))->searchable()->sortable(),
            TextColumn::make('slug')->label(__('tenants.columns.slug'))->searchable()->sortable()->copyable(),
            BooleanColumn::make('personal')->label(__('tenants.columns.personal')),
            NumberColumn::make('memberships_count')->label(__('tenants.columns.members'))->decimals(0),
        ];
    }

    #[\Override]
    public function rowClick(array $row): RowClick
    {
        return RowClick::make()->href(route('admin.realms.tenants.show', ['realm' => $this->contextString('realm'), 'tenant' => $row['id']], false));
    }

    public function actions(array $row): array
    {
        if (! Gate::allows(ManagementScope::TenantsWrite)) {
            return [];
        }

        $context = ['tenant' => $row['id']];

        return array_filter([ActionBar::menu('admin.tenants.row-actions', [
            Action::use(UpdateTenantAction::class, $context),
            Action::use(DeleteTenantAction::class, $context),
        ])]);
    }
}
