<?php
declare(strict_types=1);

use App\Admin\Enums\ManagementScope;
use App\Admin\ManagementRoles;
use App\Audit\Models\AdminEvent;
use App\Realms\Models\Realm;
use App\Resources\Models\Resource;
use App\Resources\Models\ResourceScope;
use App\Roles\Enums\RoleAdminEvent;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Tenants\Models\Tenant;

use function Tests\Helpers\managementApiToken;
use function Tests\Helpers\realmUrl;
use function Tests\Helpers\tenancyRealm;

function rolesUrl(Realm $realm, string $role = ''): string
{
    return realmUrl(Realm::master(), "/api/v1/realms/{$realm->slug}/roles".($role === '' ? '' : "/{$role}"));
}

beforeEach(function () {
    $this->realm = tenancyRealm(tenantOnRegistration: false);
    $this->resource = Resource::factory()->for($this->realm)->create(['identifier' => 'projects']);
    ResourceScope::factory()->for($this->resource)->create(['value' => 'projects:read']);
    ResourceScope::factory()->for($this->resource)->create(['value' => 'projects:write']);
});

it('requires the role write scope to create a role', function () {
    $this->getJson(rolesUrl($this->realm))->assertUnauthorized();

    $this->withToken(managementApiToken($this, ManagementScope::RolesRead))
        ->postJson(rolesUrl($this->realm), ['name' => 'Editor'])
        ->assertForbidden();

    expect($this->realm->roles()->count())->toBe(0);
});

it('creates a realm role with scopes and whole resources', function () {
    $response = $this->withToken(managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite))
        ->postJson(rolesUrl($this->realm), [
            'name' => 'Editor',
            'scopes' => ['projects:write', 'projects:read'],
            'resources' => [$this->resource->id],
        ])
        ->assertCreated()
        ->assertJsonPath('data.kind', 'realm')
        ->assertJsonPath('data.tenant', null)
        ->assertJsonPath('data.scopes', ['projects:read', 'projects:write'])
        ->assertJsonPath('data.resources', [$this->resource->id]);

    expect(Role::query()->whereKey($response->json('data.id'))->sole()->kind)->toBe(RoleKind::Realm)
        ->and(AdminEvent::query()->where('type', RoleAdminEvent::RoleCreated->value)->count())->toBe(1);
});

it('creates tenant presets and roles that belong to one tenant', function () {
    $tenant = Tenant::factory()->for($this->realm)->create();
    $token = managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite);

    $this->withToken($token)->postJson(rolesUrl($this->realm), ['name' => 'Member', 'kind' => 'tenant_preset', 'scopes' => ['projects:read']])
        ->assertCreated()->assertJsonPath('data.kind', 'tenant_preset');
    auth()->forgetGuards();
    $this->withToken($token)->postJson(rolesUrl($this->realm), ['name' => 'Member', 'kind' => 'tenant', 'tenant' => $tenant->id])
        ->assertCreated()->assertJsonPath('data.tenant', $tenant->id);
    auth()->forgetGuards();
    $this->withToken($token)->getJson(rolesUrl($this->realm)."?filter[tenant]={$tenant->id}")
        ->assertOk()->assertJsonCount(1, 'data');
});

it('refuses a misplaced role', function (array $payload, string $field, bool $tenancy = true) {
    $realm = $tenancy ? $this->realm : Realm::factory()->create();
    Role::factory()->for($this->realm)->create(['name' => 'Taken']);
    $payload = array_map(fn (mixed $value): mixed => $value === 'own-tenant' ? Tenant::factory()->for($this->realm)->create()->id : $value, $payload);

    $this->withToken(managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite))
        ->postJson(rolesUrl($realm), ['name' => 'Misplaced', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect(Role::query()->where('name', 'Misplaced')->exists())->toBeFalse();
})->with([
    'tenant role without its tenant' => [['kind' => 'tenant'], 'tenant'],
    'preset with a tenant' => [['kind' => 'tenant_preset', 'tenant' => 'own-tenant'], 'tenant'],
    'preset without tenancy' => [['kind' => 'tenant_preset'], 'kind', false],
    'unknown scope' => [['scopes' => ['orders:read']], 'scopes'],
    'taken name' => [['name' => 'Taken'], 'name'],
]);

it('updates and deletes a role', function () {
    $role = Role::factory()->for($this->realm)->create(['name' => 'Editor']);
    $token = managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite);

    $this->withToken($token)->patchJson(rolesUrl($this->realm, $role->id), ['scopes' => ['projects:read']])
        ->assertOk()->assertJsonPath('data.name', 'Editor')->assertJsonPath('data.scopes', ['projects:read']);
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson(rolesUrl($this->realm, $role->id))->assertNoContent();

    expect(Role::query()->whereKey($role->id)->exists())->toBeFalse();
});

it('protects the built-in management roles', function () {
    $token = managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite);
    $superAdmin = Realm::master()->roles()->where('name', ManagementRoles::SUPER_ADMIN)->sole();

    $this->withToken($token)->getJson(rolesUrl(Realm::master(), $superAdmin->id))
        ->assertOk()->assertJsonPath('data.protected', true);
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson(rolesUrl(Realm::master(), $superAdmin->id))->assertForbidden();
});

it('does not read or change a role through another realm', function (string $method) {
    $role = Role::factory()->create(['name' => 'Original']);

    $this->withToken(managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite))
        ->json($method, rolesUrl($this->realm, $role->id), ['name' => 'Changed'])
        ->assertNotFound();

    expect($role->refresh()->name)->toBe('Original');
})->with(['GET', 'PATCH', 'DELETE']);
