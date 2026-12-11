<?php
declare(strict_types=1);

namespace App\Tenants\Support;

use App\Auth\Models\User;
use App\Roles\Models\Role;
use App\Shared\Tenants\TenantScope;
use App\Tenants\Models\Membership;
use App\Tenants\Services\TenantMemberships;
use Lock\Server\Shared\Scopes\ScopeTemplate;
use Lock\Server\Tokens\Pipeline\AccessTokenApi;
use Lock\Server\Tokens\Pipeline\AccessTokenPipeline;
use Lock\Server\Tokens\Pipeline\AuthorizationCodeEvent;
use Lock\Server\Tokens\Pipeline\TokenExchangeEvent;

/**
 * The active tenant and the user's roles in it ride on the access token, so a
 * resource server can authorize without asking Lock. The pipeline runs again
 * on every refresh, so both follow the current membership.
 */
final readonly class TenantTokenClaims
{
    public const string TENANT = 'tenant';

    public const string TENANT_ROLES = 'tenant_roles';

    /** @var list<string> */
    private const array USER_BOUND_GRANTS = ['authorization_code', 'token_exchange'];

    public function __construct(private TenantMemberships $memberships) {}

    public static function register(AccessTokenPipeline $pipeline, self $claims): void
    {
        foreach (self::USER_BOUND_GRANTS as $grant) {
            $pipeline->register($grant, $claims(...));
        }
    }

    public function __invoke(AuthorizationCodeEvent|TokenExchangeEvent $event, AccessTokenApi $api): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $membership = $this->activeMembership($event->user, $event->scopes);

        if (! $membership instanceof Membership) {
            return;
        }

        $api->setAccessTokenClaim(self::TENANT, [
            'id' => $membership->tenant->id,
            'slug' => $membership->tenant->slug,
            'name' => $membership->tenant->name,
        ]);
        $api->setAccessTokenClaim(self::TENANT_ROLES, $membership->roles->sortBy('name')->map(fn (Role $role): string => $role->name)->values()->all());
    }

    /** @param  list<string>  $scopes */
    private function activeMembership(User $user, array $scopes): ?Membership
    {
        $slugs = array_values(array_filter(array_map(
            fn (string $scope): ?string => ScopeTemplate::match(TenantScope::TEMPLATE, $scope),
            $scopes,
        )));

        return count($slugs) === 1 ? $this->memberships->find($user->id, $slugs[0]) : null;
    }
}
