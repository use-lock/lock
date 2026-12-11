<?php

declare(strict_types=1);

namespace App\Tenants;

use App\Shared\Tenants\Contracts\ProvisionsPersonalTenant;
use App\Tenants\Actions\ProvisionPersonalTenant;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use App\Tenants\Services\TenantScopeGrantFilter;
use App\Tenants\Services\TenantScopeParameterPolicy;
use App\Tenants\Support\TenantTokenClaims;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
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

        TenantTokenClaims::register($this->app->make(AccessTokenPipeline::class), $this->app->make(TenantTokenClaims::class));
    }
}
