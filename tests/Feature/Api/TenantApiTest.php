<?php
declare(strict_types=1);

use App\Admin\Enums\ManagementScope;
use App\Audit\Models\AdminEvent;
use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;

use function Tests\Helpers\managementApiToken;
use function Tests\Helpers\realmUrl;
use function Tests\Helpers\tenancyRealm;

function tenantsUrl(Realm $realm, string $path = ''): string
{
    return realmUrl(Realm::master(), "/api/v1/realms/{$realm->slug}/tenants".($path === '' ? '' : '/'.ltrim($path, '/')));
}

beforeEach(function () {
    $this->realm = tenancyRealm(tenantOnRegistration: false);
});

it('requires authentication and the tenant write scope', function () {
    $this->getJson(tenantsUrl($this->realm))->assertUnauthorized();

    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead))
        ->postJson(tenantsUrl($this->realm), ['name' => 'Acme'])
        ->assertForbidden();

    expect($this->realm->tenants()->count())->toBe(0);
});

it('lists and filters only the tenants of the addressed realm', function () {
    Tenant::factory()->for($this->realm)->create(['name' => 'Acme', 'slug' => 'acme']);
    $globex = Tenant::factory()->for($this->realm)->create(['name' => 'Globex', 'slug' => 'globex']);
    Tenant::factory()->create(['name' => 'Elsewhere', 'slug' => 'globex']);
    $token = managementApiToken($this, ManagementScope::TenantsRead);

    $this->withToken($token)->getJson(tenantsUrl($this->realm).'?sort=-name&per_page=1')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Globex');
    auth()->forgetGuards();
    $this->withToken($token)->getJson(tenantsUrl($this->realm).'?filter[slug]=globex')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $globex->id)
        ->assertJsonPath('data.0.realm', $this->realm->slug)
        ->assertJsonPath('data.0.members', 0);
});

it('creates a tenant with an owner who holds the owner presets', function () {
    $owner = User::factory()->for($this->realm)->create();
    $ownerRole = Role::factory()->for($this->realm)->create(['kind' => RoleKind::TenantOwner]);

    $response = $this->withToken(managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite))
        ->postJson(tenantsUrl($this->realm), ['name' => 'Acme Corp', 'owner' => $owner->id])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'acme-corp')
        ->assertJsonPath('data.personal', false)
        ->assertJsonPath('data.members', 1);

    $tenant = $this->realm->tenants()->whereKey($response->json('data.id'))->sole();
    expect($tenant->memberships()->sole()->roles->modelKeys())->toBe([$ownerRole->id])
        ->and(AdminEvent::query()->where('type', TenantAdminEvent::TenantCreated->value)->count())->toBe(1);
});

it('creates a tenant without members under a chosen slug', function () {
    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite))
        ->postJson(tenantsUrl($this->realm), ['name' => 'Acme', 'slug' => 'acme-hq'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'acme-hq')
        ->assertJsonPath('data.members', 0);
});

it('refuses a taken or malformed slug and an owner from another realm', function (array $payload, string $field) {
    Tenant::factory()->for($this->realm)->create(['slug' => 'taken']);

    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite))
        ->postJson(tenantsUrl($this->realm), ['name' => 'Acme', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'taken slug' => [['slug' => 'taken'], 'slug'],
    'malformed slug' => [['slug' => 'Not A Slug'], 'slug'],
    'foreign owner' => [fn (): array => ['owner' => User::factory()->create()->id], 'owner'],
]);

it('refuses to create a tenant in a realm without tenancy', function () {
    $plain = Realm::factory()->create();

    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite))
        ->postJson(tenantsUrl($plain), ['name' => 'Acme'])
        ->assertConflict();

    expect($plain->tenants()->count())->toBe(0);
});

it('renames and deletes a tenant', function () {
    $tenant = Tenant::factory()->for($this->realm)->create(['name' => 'Acme', 'slug' => 'acme']);
    $token = managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite);

    $this->withToken($token)->patchJson(tenantsUrl($this->realm, $tenant->id), ['name' => 'Acme Corp'])
        ->assertOk()->assertJsonPath('data.name', 'Acme Corp')->assertJsonPath('data.slug', 'acme');
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson(tenantsUrl($this->realm, $tenant->id))->assertNoContent();

    expect(Tenant::query()->whereKey($tenant->id)->exists())->toBeFalse()
        ->and(AdminEvent::query()->whereIn('type', [TenantAdminEvent::TenantUpdated->value, TenantAdminEvent::TenantDeleted->value])->count())->toBe(2);
});

it('does not read or change a tenant through another realm', function (string $method) {
    $tenant = Tenant::factory()->create(['name' => 'Original']);

    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite))
        ->json($method, tenantsUrl($this->realm, $tenant->id), ['name' => 'Changed'])
        ->assertNotFound();

    expect($tenant->refresh()->name)->toBe('Original');
})->with(['GET', 'PATCH', 'DELETE']);

it('adds a member with roles, replaces them and removes the member', function () {
    $tenant = Tenant::factory()->for($this->realm)->create();
    $user = User::factory()->for($this->realm)->create(['name' => 'Ada']);
    $preset = Role::factory()->for($this->realm)->create(['name' => 'Member', 'kind' => RoleKind::TenantPreset]);
    $own = Role::factory()->for($this->realm)->create(['name' => 'Auditor', 'kind' => RoleKind::Tenant, 'tenant_id' => $tenant->id]);
    $url = tenantsUrl($this->realm, "{$tenant->id}/members/{$user->id}");
    $token = managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite);

    $this->withToken($token)->putJson($url, ['roles' => [$preset->id, $own->id]])
        ->assertOk()
        ->assertJsonPath('data.user', $user->id)
        ->assertJsonPath('data.roles.0.name', 'Auditor')
        ->assertJsonPath('data.roles.1.name', 'Member');
    auth()->forgetGuards();
    $this->withToken($token)->putJson($url, ['roles' => [$preset->id]])->assertOk()->assertJsonCount(1, 'data.roles');
    auth()->forgetGuards();
    $this->withToken($token)->getJson(tenantsUrl($this->realm, "{$tenant->id}/members"))->assertOk()->assertJsonCount(1, 'data');
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson($url)->assertNoContent();

    expect(Membership::query()->where('tenant_id', $tenant->id)->exists())->toBeFalse();
});

it('refuses roles that do not count in the tenant and users of another realm', function () {
    $tenant = Tenant::factory()->for($this->realm)->create();
    $user = User::factory()->for($this->realm)->create();
    $realmRole = Role::factory()->for($this->realm)->create(['kind' => RoleKind::Realm]);
    $otherTenantRole = Role::factory()->for($this->realm)->create([
        'kind' => RoleKind::Tenant,
        'tenant_id' => Tenant::factory()->for($this->realm)->create()->id,
    ]);
    $token = managementApiToken($this, ManagementScope::TenantsRead, ManagementScope::TenantsWrite);

    foreach ([$realmRole, $otherTenantRole] as $role) {
        $this->withToken($token)->putJson(tenantsUrl($this->realm, "{$tenant->id}/members/{$user->id}"), ['roles' => [$role->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('roles.0');
        auth()->forgetGuards();
    }

    $this->withToken($token)->putJson(tenantsUrl($this->realm, "{$tenant->id}/members/".User::factory()->create()->id), ['roles' => []])
        ->assertNotFound();

    expect($tenant->memberships()->count())->toBe(0);
});
