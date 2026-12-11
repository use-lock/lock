<?php
declare(strict_types=1);

namespace App\Tenants\Ui\Concerns;

use App\Realms\Models\Realm;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * A tenant is only reachable through its own realm, and a membership only
 * through its own tenant: the `tenant` or `membership` context alone would let
 * a signed reference from one realm's console address another realm's rows.
 */
trait ResolvesTenant
{
    private function realm(): Realm
    {
        return $this->contextModel('realm', Realm::class);
    }

    private function tenant(): Tenant
    {
        $tenant = $this->tenantOrNull();

        abort_unless($tenant instanceof Tenant, 404);

        return $tenant;
    }

    private function tenantOrNull(): ?Tenant
    {
        $realm = $this->contextModelOrNull('realm', Realm::class);
        $tenant = $this->contextModelOrNull('tenant', Tenant::class);

        return $realm instanceof Realm && $tenant instanceof Tenant && $tenant->realm_id === $realm->id ? $tenant : null;
    }

    private function membership(): Membership
    {
        $membership = $this->membershipOrNull();

        abort_unless($membership instanceof Membership, 404);

        return $membership;
    }

    private function membershipOrNull(): ?Membership
    {
        $tenant = $this->tenantOrNull();
        $membership = $this->contextModelOrNull('membership', Membership::class);

        return $tenant instanceof Tenant && $membership instanceof Membership && $membership->tenant_id === $tenant->id ? $membership : null;
    }

    /**
     * The roles that count inside the tenant: the realm's presets and the
     * tenant's own roles.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(Tenant $tenant): Collection
    {
        return Role::query()
            ->where('realm_id', $tenant->realm_id)
            ->where(fn (Builder $kinds): Builder => $kinds->whereIn('kind', [RoleKind::TenantPreset->value, RoleKind::TenantOwner->value])
                ->orWhere(fn (Builder $own): Builder => $own->where('kind', RoleKind::Tenant->value)->where('tenant_id', $tenant->id)))
            ->orderBy('name')
            ->get();
    }
}
