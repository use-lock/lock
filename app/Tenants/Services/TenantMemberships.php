<?php
declare(strict_types=1);

namespace App\Tenants\Services;

use App\Realms\Models\Realm;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Lock\Server\Shared\Realms\RealmResolver;

/**
 * Looks up a user's tenants in the current realm. A realm without tenancy has
 * none, so a tenant scope can never be granted there.
 */
final readonly class TenantMemberships
{
    public function __construct(private RealmResolver $realms) {}

    public function find(?string $userIdentifier, string $slug): ?Membership
    {
        $realm = $this->tenancyRealm();

        if (! $realm instanceof Realm || $userIdentifier === null) {
            return null;
        }

        return Membership::query()
            ->where('user_id', $userIdentifier)
            ->whereHas('tenant', fn (Builder $tenant): Builder => $tenant->where('realm_id', $realm->id)->where('slug', $slug))
            ->with(['tenant', 'roles.scopes', 'roles.resources.scopes'])
            ->first();
    }

    /**
     * @return array<string, string> tenant slug => tenant name
     */
    public function options(?string $userIdentifier): array
    {
        $realm = $this->tenancyRealm();

        if (! $realm instanceof Realm || $userIdentifier === null) {
            return [];
        }

        /** @var array<string, string> */
        return Tenant::query()
            ->where('realm_id', $realm->id)
            ->whereHas('memberships', fn (Builder $membership): Builder => $membership->where('user_id', $userIdentifier))
            ->orderBy('name')
            ->pluck('name', 'slug')
            ->all();
    }

    public function tenancyRealm(): ?Realm
    {
        $realm = $this->realms->current();

        return $realm instanceof Realm && $realm->hasTenancy() ? $realm : null;
    }
}
