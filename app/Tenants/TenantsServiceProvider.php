<?php

declare(strict_types=1);

namespace App\Tenants;

use App\Admin\Enums\ManagementScope;
use App\Realms\Models\Realm;
use App\Shared\Tenants\Contracts\ProvisionsPersonalTenant;
use App\Tenants\Actions\ProvisionPersonalTenant;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use App\Tenants\Services\TenantScopeGrantFilter;
use App\Tenants\Services\TenantScopeParameterPolicy;
use App\Tenants\Support\TenantTokenClaims;
use App\Tenants\Ui\Pages\TenantsPage;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Lattice\Core\Facades\Lattice;
use Lattice\Core\Support\Affix;
use Lattice\Ui\Components\MenuItem;
use Lock\Server\Shared\Scopes\ScopeGrantFilter;
use Lock\Server\Shared\Scopes\ScopeParameterPolicy;
use Lock\Server\Tokens\Pipeline\AccessTokenPipeline;

final class TenantsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ProvisionsPersonalTenant::class, ProvisionPersonalTenant::class);
        $this->app->singleton(ScopeParameterPolicy::class, TenantScopeParameterPolicy::class);
        $this->app->singleton(ScopeGrantFilter::class, TenantScopeGrantFilter::class);
    }

    public function boot(): void
    {
        Relation::morphMap(['tenant' => Tenant::class, 'tenant-membership' => Membership::class]);

        Lattice::extend(
            'admin.sidebar.realm',
            static fn (Realm $realm): MenuItem => MenuItem::fromPage(TenantsPage::class, ['realm' => $realm->slug])
                ->label(__('navigation.tenants'))
                ->prefix(Affix::icon('layout-dashboard'))
                ->can(ManagementScope::TenantsRead)
                ->hidden(! $realm->hasTenancy()),
            priority: 35,
        );

        Lattice::context('tenant', fn (string $value): Tenant => Tenant::query()->findOrFail($value));
        Lattice::context('membership', fn (string $value): Membership => Membership::query()->findOrFail($value));

        TenantTokenClaims::register($this->app->make(AccessTokenPipeline::class), $this->app->make(TenantTokenClaims::class));
    }
}
