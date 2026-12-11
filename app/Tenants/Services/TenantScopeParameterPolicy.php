<?php
declare(strict_types=1);

namespace App\Tenants\Services;

use App\Shared\Tenants\TenantScope;
use App\Tenants\Models\Membership;
use Lock\Server\Scopes\AssignedScopeParameterPolicy;
use Lock\Server\Shared\Clients\Client;
use Lock\Server\Shared\Scopes\Scope;
use Lock\Server\Shared\Scopes\ScopeParameterPolicy;

/**
 * A user may only act in a tenant they belong to, and the consent screen offers
 * exactly those tenants. Every other template keeps the server's rule.
 */
final readonly class TenantScopeParameterPolicy implements ScopeParameterPolicy
{
    public function __construct(
        private TenantMemberships $memberships,
        private AssignedScopeParameterPolicy $assigned,
    ) {}

    public function allows(Scope $scope, string $grantType, ?Client $client, ?string $userIdentifier, array $audiences): bool
    {
        if (! TenantScope::names($scope) || $userIdentifier === null) {
            return $this->assigned->allows($scope, $grantType, $client, $userIdentifier, $audiences);
        }

        return $scope->parameter !== null && $this->memberships->find($userIdentifier, $scope->parameter) instanceof Membership;
    }

    public function options(Scope $template, ?Client $client, ?string $userIdentifier, array $audiences): array
    {
        if (! TenantScope::names($template)) {
            return $this->assigned->options($template, $client, $userIdentifier, $audiences);
        }

        return $this->memberships->options($userIdentifier);
    }
}
