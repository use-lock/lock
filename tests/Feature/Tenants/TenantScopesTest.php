<?php
declare(strict_types=1);

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Resources\Models\Resource;
use App\Resources\Models\ResourceScope;
use App\Resources\Support\ResourceScopeCatalog;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Shared\Tenants\TenantScope;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use App\Tenants\Support\TenantTokenClaims;
use Lock\Server\Shared\Scopes\Scope;
use Lock\Server\Shared\Scopes\ScopeGrantFilter;
use Lock\Server\Shared\Scopes\ScopeParameterPolicy;
use Lock\Server\Tokens\Pipeline\AccessTokenApi;
use Lock\Server\Tokens\Pipeline\AuthorizationCodeEvent;

use function Tests\Helpers\realmClient;
use function Tests\Helpers\tenancyRealm;

function tenantScope(string $slug): Scope
{
    return new Scope("tenant:{$slug}", '', template: TenantScope::TEMPLATE, parameter: $slug);
}

/**
 * @param  list<Scope>  $scopes
 * @return list<string>
 */
function grantedIn(Realm $realm, array $scopes, ?User $user): array
{
    return $realm->runAsCurrent(fn (): array => array_map(
        fn (Scope $scope): string => $scope->id,
        app(ScopeGrantFilter::class)->filter($scopes, 'authorization_code', null, $user?->id, []),
    ));
}

function memberOf(Tenant $tenant, User $user, Role ...$roles): Membership
{
    $membership = Membership::factory()->for($tenant)->for($user)->create();
    $membership->roles()->sync(array_map(fn (Role $role): string => $role->id, $roles));

    return $membership;
}

function roleGranting(Realm $realm, RoleKind $kind, ResourceScope ...$scopes): Role
{
    $role = Role::factory()->for($realm)->create(['kind' => $kind]);
    $role->scopes()->sync(array_map(fn (ResourceScope $scope): string => $scope->id, $scopes));

    return $role;
}

/**
 * @param  list<string>  $scopes
 * @return array<string, mixed>
 */
function tenantClaims(Realm $realm, User $user, array $scopes): array
{
    $client = realmClient($realm)->snapshot();

    return $realm->runAsCurrent(function () use ($client, $user, $scopes): array {
        $api = new AccessTokenApi;
        app(TenantTokenClaims::class)(new AuthorizationCodeEvent($user, $client, $scopes, 'authorization_code'), $api);

        return $api->accessTokenClaims();
    });
}

beforeEach(function () {
    $this->realm = tenancyRealm();
    $this->resource = Resource::factory()->for($this->realm)->create();
    $this->read = ResourceScope::factory()->for($this->resource)->create(['value' => 'projects:read']);
    $this->write = ResourceScope::factory()->for($this->resource)->create(['value' => 'projects:write']);
    $this->user = User::factory()->for($this->realm)->create();
    $this->acme = Tenant::factory()->for($this->realm)->create(['slug' => 'acme', 'name' => 'Acme']);
});

it('serves the tenant scope only in a realm with tenancy', function () {
    $plain = Realm::factory()->create();

    expect($this->realm->runAsCurrent(fn (): array => app(ResourceScopeCatalog::class)->scopes([])))->toHaveKey(TenantScope::TEMPLATE)
        ->and($plain->runAsCurrent(fn (): array => app(ResourceScopeCatalog::class)->scopes([])))->not->toHaveKey(TenantScope::TEMPLATE);
});

it('allows a tenant scope only for a member of that tenant', function () {
    memberOf($this->acme, $this->user);
    Tenant::factory()->for($this->realm)->create(['slug' => 'globex']);
    $policy = app(ScopeParameterPolicy::class);

    $allows = fn (string $slug): bool => $this->realm->runAsCurrent(
        fn (): bool => $policy->allows(tenantScope($slug), 'authorization_code', null, $this->user->id, []),
    );

    expect($allows('acme'))->toBeTrue()
        ->and($allows('globex'))->toBeFalse()
        ->and($allows('unknown'))->toBeFalse();
});

it('offers the user\'s own tenants on the consent screen', function () {
    memberOf($this->acme, $this->user);
    memberOf(Tenant::factory()->for($this->realm)->create(['slug' => 'beta', 'name' => 'Beta']), $this->user);
    Tenant::factory()->for($this->realm)->create(['slug' => 'globex']);

    $options = $this->realm->runAsCurrent(fn (): array => app(ScopeParameterPolicy::class)
        ->options(new Scope(TenantScope::TEMPLATE, '', template: TenantScope::TEMPLATE), null, $this->user->id, []));

    expect($options)->toBe(['acme' => 'Acme', 'beta' => 'Beta']);
});

it('narrows resource scopes to what the realm roles and the active tenant\'s roles grant', function () {
    $this->user->roles()->attach(roleGranting($this->realm, RoleKind::Realm, $this->read));
    memberOf($this->acme, $this->user, roleGranting($this->realm, RoleKind::TenantPreset, $this->write));
    $requested = [new Scope('openid'), new Scope('projects:read'), new Scope('projects:write')];

    expect(grantedIn($this->realm, $requested, $this->user))->toBe(['openid', 'projects:read'])
        ->and(grantedIn($this->realm, [...$requested, tenantScope('acme')], $this->user))
        ->toBe(['openid', 'projects:read', 'projects:write', 'tenant:acme']);
});

it('grants every scope of a resource a tenant role holds whole', function () {
    $role = Role::factory()->for($this->realm)->create(['kind' => RoleKind::TenantPreset]);
    $role->resources()->attach($this->resource);
    memberOf($this->acme, $this->user, $role);

    expect(grantedIn($this->realm, [new Scope('projects:read'), new Scope('projects:write'), tenantScope('acme')], $this->user))
        ->toBe(['projects:read', 'projects:write', 'tenant:acme']);
});

it('drops the tenant scopes when a token would act in two tenants', function () {
    $globex = Tenant::factory()->for($this->realm)->create(['slug' => 'globex']);
    memberOf($this->acme, $this->user, roleGranting($this->realm, RoleKind::TenantPreset, $this->read));
    memberOf($globex, $this->user);

    expect(grantedIn($this->realm, [new Scope('projects:read'), tenantScope('acme'), tenantScope('globex')], $this->user))->toBeEmpty();
});

it('keeps every scope without a user or outside tenancy', function () {
    $plain = Realm::factory()->create();
    $requested = [new Scope('projects:read'), new Scope('projects:write')];

    expect(grantedIn($this->realm, $requested, null))->toBe(['projects:read', 'projects:write'])
        ->and(grantedIn($plain, $requested, User::factory()->for($plain)->create()))->toBe(['projects:read', 'projects:write']);
});

it('carries the active tenant and the roles held in it on the access token', function () {
    memberOf(
        $this->acme,
        $this->user,
        Role::factory()->for($this->realm)->create(['name' => 'Editor', 'kind' => RoleKind::TenantPreset]),
        Role::factory()->for($this->realm)->create(['name' => 'Billing', 'kind' => RoleKind::TenantPreset]),
    );

    expect(tenantClaims($this->realm, $this->user, ['openid', 'tenant:acme']))->toBe([
        TenantTokenClaims::TENANT => ['id' => $this->acme->id, 'slug' => 'acme', 'name' => 'Acme'],
        TenantTokenClaims::TENANT_ROLES => ['Billing', 'Editor'],
    ])->and(tenantClaims($this->realm, $this->user, ['openid']))->toBeEmpty();
});
