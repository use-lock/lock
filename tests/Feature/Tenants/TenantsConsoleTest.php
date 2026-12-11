<?php

declare(strict_types=1);

namespace Tests\Feature\Tenants;

use App\Admin\Enums\ManagementScope;
use App\Audit\Models\AdminEvent;
use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use App\Tenants\Ui\Actions\AddTenantMemberAction;
use App\Tenants\Ui\Actions\CreateTenantAction;
use App\Tenants\Ui\Actions\DeleteTenantAction;
use App\Tenants\Ui\Actions\RemoveTenantMemberAction;
use App\Tenants\Ui\Actions\UpdateTenantAction;
use App\Tenants\Ui\Actions\UpdateTenantMemberAction;
use App\Tenants\Ui\Tables\TenantMembersTable;
use App\Tenants\Ui\Tables\TenantsTable;

use function Tests\Helpers\globalAdmin;
use function Tests\Helpers\globalAdminWith;
use function Tests\Helpers\latticeSchema;
use function Tests\Helpers\menuItemHrefs;

beforeEach(function () {
    $this->realm = Realm::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
    $this->realm->writeSettings(['tenancy' => true, 'tenant_on_registration' => false]);
    $this->other = Realm::factory()->create(['name' => 'Globex', 'slug' => 'globex']);
    $this->other->writeSettings(['tenancy' => true, 'tenant_on_registration' => false]);
});

test('the tenants console is only served for a realm with tenancy', function () {
    $plain = Realm::factory()->create(['slug' => 'plain']);

    $this->actingAs(globalAdmin());
    $this->get('/admin/realms/acme/tenants')->assertOk();
    $this->get('/admin/realms/plain/tenants')->assertNotFound();
    $this->callDeniedAction(CreateTenantAction::class, ['name' => 'Nope'], ['realm' => 'plain'])->assertForbidden();

    expect($plain->tenants()->exists())->toBeFalse();
});

test('the sidebar lists tenants only for a realm with tenancy', function () {
    Realm::factory()->create(['slug' => 'plain']);
    $this->actingAs(globalAdmin());

    $hrefs = fn (string $realm): array => menuItemHrefs(latticeSchema(
        $this->get(route('admin.realms.settings', ['realm' => $realm]))->assertOk(),
        'props.lattice.layout.schema',
    )->firstOfTypeOrFail('menu', 'admin-sidebar-menu'));

    expect($hrefs('acme'))->toContain('/admin/realms/acme/tenants')
        ->and($hrefs('plain'))->not->toContain('/admin/realms/plain/tenants');
});

test('an admin creates a tenant with an owner and lands on it', function () {
    $owner = User::factory()->for($this->realm)->create(['email' => 'owner@acme.test']);
    $ownerRole = Role::factory()->for($this->realm)->create(['kind' => RoleKind::TenantOwner]);

    $this->actingAs(globalAdmin())->callAction(CreateTenantAction::class, [
        'name' => 'Acme Corp',
        'slug' => '',
        'owner' => 'owner@acme.test',
    ], ['realm' => 'acme'])->assertOk();

    $tenant = $this->realm->tenants()->sole();

    expect($tenant->slug)->toBe('acme-corp')
        ->and($tenant->memberships()->sole()->user_id)->toBe($owner->id)
        ->and($tenant->memberships()->sole()->roles->modelKeys())->toBe([$ownerRole->id])
        ->and(AdminEvent::query()->where('type', TenantAdminEvent::TenantCreated->value)->exists())->toBeTrue();
});

test('an owner from another realm and a taken slug are refused', function () {
    User::factory()->for($this->other)->create(['email' => 'stranger@globex.test']);
    Tenant::factory()->for($this->realm)->create(['slug' => 'taken']);

    $this->actingAs(globalAdmin());
    $this->callAction(CreateTenantAction::class, ['name' => 'Acme', 'owner' => 'stranger@globex.test'], ['realm' => 'acme'])->assertInvalid(['owner']);
    $this->callAction(CreateTenantAction::class, ['name' => 'Acme', 'slug' => 'taken'], ['realm' => 'acme'])->assertInvalid(['slug']);

    expect($this->realm->tenants()->count())->toBe(1);
});

test('renaming and deleting a tenant works from the console', function () {
    $tenant = Tenant::factory()->for($this->realm)->create(['name' => 'Acme', 'slug' => 'acme']);
    $context = ['realm' => 'acme', 'tenant' => $tenant->id];

    $this->actingAs(globalAdmin());
    $this->get("/admin/realms/acme/tenants/{$tenant->id}")->assertOk();
    $this->callAction(UpdateTenantAction::class, ['name' => 'Acme HQ', 'slug' => 'acme-hq'], $context)->assertOk();

    expect($tenant->refresh()->slug)->toBe('acme-hq');

    $this->callAction(DeleteTenantAction::class, [], $context)->assertOk();

    expect(Tenant::query()->whereKey($tenant->id)->exists())->toBeFalse();
});

test('members are added, given roles and removed', function () {
    $tenant = Tenant::factory()->for($this->realm)->create();
    $user = User::factory()->for($this->realm)->create(['email' => 'ada@acme.test']);
    $preset = Role::factory()->for($this->realm)->create(['kind' => RoleKind::TenantPreset, 'name' => 'Member']);
    $own = Role::factory()->for($this->realm)->create(['kind' => RoleKind::Tenant, 'tenant_id' => $tenant->id, 'name' => 'Billing']);
    $context = ['realm' => 'acme', 'tenant' => $tenant->id];

    $this->actingAs(globalAdmin());
    $this->callAction(AddTenantMemberAction::class, ['email' => 'ada@acme.test', 'role_ids' => [$preset->id]], $context)->assertOk();

    $membership = $tenant->memberships()->sole();
    expect($membership->user_id)->toBe($user->id)
        ->and($membership->roles->modelKeys())->toBe([$preset->id]);

    $rows = $this->loadTable(TenantMembersTable::class, context: $context)->assertOk()->json('data');
    expect(collect(is_array($rows) ? $rows : [])->pluck('email')->all())->toBe(['ada@acme.test']);

    $this->callAction(UpdateTenantMemberAction::class, ['role_ids' => [$own->id]], [...$context, 'membership' => $membership->id])->assertOk();
    expect($membership->refresh()->roles->modelKeys())->toBe([$own->id]);

    $this->callAction(RemoveTenantMemberAction::class, [], [...$context, 'membership' => $membership->id])->assertOk();
    expect(Membership::query()->whereKey($membership->id)->exists())->toBeFalse();
});

test('a user of another realm cannot be added and a realm role cannot be held in a tenant', function () {
    $tenant = Tenant::factory()->for($this->realm)->create();
    User::factory()->for($this->other)->create(['email' => 'stranger@globex.test']);
    User::factory()->for($this->realm)->create(['email' => 'ada@acme.test']);
    $realmRole = Role::factory()->for($this->realm)->create(['kind' => RoleKind::Realm]);
    $context = ['realm' => 'acme', 'tenant' => $tenant->id];

    $this->actingAs(globalAdmin());
    $this->callAction(AddTenantMemberAction::class, ['email' => 'stranger@globex.test'], $context)->assertInvalid(['email']);
    $this->callAction(AddTenantMemberAction::class, ['email' => 'ada@acme.test', 'role_ids' => [$realmRole->id]], $context)->assertInvalid(['role_ids']);

    expect($tenant->memberships()->exists())->toBeFalse();
});

test('a tenant and its members are only reachable through their own realm', function () {
    $tenant = Tenant::factory()->for($this->realm)->create(['slug' => 'acme']);
    $membership = Membership::factory()->for($tenant)->for(User::factory()->for($this->realm))->create();
    Tenant::factory()->for($this->other)->create(['slug' => 'elsewhere']);

    $this->actingAs(globalAdmin());

    $rows = $this->loadTable(TenantsTable::class, context: ['realm' => 'acme'])->assertOk()->json('data');
    expect(collect(is_array($rows) ? $rows : [])->pluck('slug')->all())->toBe(['acme']);

    $this->get("/admin/realms/globex/tenants/{$tenant->id}")->assertNotFound();
    $this->callDeniedAction(UpdateTenantAction::class, ['name' => 'Hijacked', 'slug' => 'hijacked'], ['realm' => 'globex', 'tenant' => $tenant->id])->assertForbidden();
    $this->callDeniedAction(RemoveTenantMemberAction::class, [], ['realm' => 'globex', 'tenant' => $tenant->id, 'membership' => $membership->id])->assertForbidden();

    expect($tenant->refresh()->slug)->toBe('acme')
        ->and(Membership::query()->whereKey($membership->id)->exists())->toBeTrue();
});

test('a view-only admin reads the tenants console but cannot change anything', function () {
    $tenant = Tenant::factory()->for($this->realm)->create(['slug' => 'acme']);
    $context = ['realm' => 'acme', 'tenant' => $tenant->id];

    $this->actingAs(globalAdminWith(ManagementScope::TenantsRead));
    $this->get('/admin/realms/acme/tenants')->assertOk();
    $this->get("/admin/realms/acme/tenants/{$tenant->id}")->assertOk();
    $this->loadTable(TenantsTable::class, context: ['realm' => 'acme'])->assertOk();

    $this->callDeniedAction(CreateTenantAction::class, ['name' => 'New'], ['realm' => 'acme'])->assertForbidden();
    $this->callDeniedAction(UpdateTenantAction::class, ['name' => 'Renamed', 'slug' => 'renamed'], $context)->assertForbidden();
    $this->callDeniedAction(DeleteTenantAction::class, [], $context)->assertForbidden();

    expect($tenant->refresh()->slug)->toBe('acme');
});

test('the tenants console is closed without a tenants scope', function () {
    $this->actingAs(globalAdminWith(ManagementScope::AdminEventsRead));
    $this->get('/admin/realms/acme/tenants')->assertForbidden();
    $this->loadDeniedTable(TenantsTable::class, context: ['realm' => 'acme'])->assertForbidden();
});
