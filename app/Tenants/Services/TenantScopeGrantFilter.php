<?php
declare(strict_types=1);

namespace App\Tenants\Services;

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Shared\Tenants\TenantScope;
use App\Tenants\Models\Membership;
use Lock\Server\Shared\Clients\Client;
use Lock\Server\Shared\Scopes\Scope;
use Lock\Server\Shared\Scopes\ScopeGrantFilter;

/**
 * In a realm with tenancy a user's token acts in at most one tenant, and a
 * resource scope reaches it only through a role: one held across the realm or
 * one held in that tenant. Tokens without a user, and realms without tenancy,
 * keep every scope.
 */
final readonly class TenantScopeGrantFilter implements ScopeGrantFilter
{
    public function __construct(
        private TenantMemberships $memberships,
        private RoleGrants $grants,
    ) {}

    public function filter(array $scopes, string $grantType, ?Client $client, ?string $userIdentifier, array $audiences): array
    {
        $realm = $this->memberships->tenancyRealm();
        $user = $realm instanceof Realm && $userIdentifier !== null
            ? User::query()->whereKey($userIdentifier)->where('realm_id', $realm->id)->first()
            : null;

        if (! $realm instanceof Realm || ! $user instanceof User) {
            return $scopes;
        }

        $membership = $this->activeMembership($scopes, $userIdentifier);
        $granted = $this->grants->scopes($user, $membership);
        $roleBound = $this->grants->roleBound($realm);

        return array_values(array_filter($scopes, fn (Scope $scope): bool => match (true) {
            TenantScope::names($scope) => $membership instanceof Membership,
            in_array($scope->id, $roleBound, true) => in_array($scope->id, $granted, true),
            default => true,
        }));
    }

    /**
     * Two tenant scopes leave it open which tenant the token acts in, so
     * neither is granted.
     *
     * @param  list<Scope>  $scopes
     */
    private function activeMembership(array $scopes, ?string $userIdentifier): ?Membership
    {
        $tenantScopes = array_values(array_filter($scopes, TenantScope::names(...)));

        if (count($tenantScopes) !== 1 || $tenantScopes[0]->parameter === null) {
            return null;
        }

        return $this->memberships->find($userIdentifier, $tenantScopes[0]->parameter);
    }
}
