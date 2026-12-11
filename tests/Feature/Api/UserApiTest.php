<?php
declare(strict_types=1);

use App\Admin\Enums\ApiResource;
use App\Admin\Enums\ManagementScope;
use App\Admin\ManagementApi;
use App\Audit\Models\AdminEvent;
use App\Auth\Enums\UserAdminEvent;
use App\Auth\Models\User;
use App\Auth\Notifications\RealmResetPassword;
use App\Auth\Notifications\RealmVerifyEmail;
use App\Realms\Models\Realm;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use Illuminate\Support\Facades\Notification;

use function Tests\Helpers\globalAdminWith;
use function Tests\Helpers\managementApiToken;
use function Tests\Helpers\provisionManagementApi;
use function Tests\Helpers\realmUrl;
use function Tests\Helpers\tenancyRealm;

function usersUrl(Realm $realm, string $path = ''): string
{
    return realmUrl(Realm::master(), "/api/v1/realms/{$realm->slug}/users".($path === '' ? '' : '/'.ltrim($path, '/')));
}

beforeEach(function () {
    $this->realm = tenancyRealm(tenantOnRegistration: false);
});

it('requires authentication and the user scopes', function () {
    $this->getJson(usersUrl($this->realm))->assertUnauthorized();

    $this->withToken(managementApiToken($this, ManagementScope::UsersRead))
        ->postJson(usersUrl($this->realm), ['name' => 'Wanda', 'email' => 'wanda@example.com'])
        ->assertForbidden();

    expect($this->realm->users()->count())->toBe(0);
});

it('lists and filters only the users of the addressed realm', function () {
    User::factory()->for($this->realm)->create(['name' => 'Ada', 'email' => 'ada@example.com']);
    $blocked = User::factory()->for($this->realm)->create(['name' => 'Bob', 'email' => 'bob@example.com', 'blocked_at' => now()]);
    User::factory()->unverified()->for($this->realm)->create(['name' => 'Cleo', 'email' => 'cleo@example.com']);
    User::factory()->create(['email' => 'bob@elsewhere.test']);
    $token = managementApiToken($this, ManagementScope::UsersRead);

    $this->withToken($token)->getJson(usersUrl($this->realm))
        ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.email', 'ada@example.com');
    auth()->forgetGuards();
    $this->withToken($token)->getJson(usersUrl($this->realm).'?filter[blocked]=true')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $blocked->id)
        ->assertJsonPath('data.0.realm', $this->realm->slug);
    auth()->forgetGuards();
    $this->withToken($token)->getJson(usersUrl($this->realm).'?filter[verified]=false')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Cleo');
    auth()->forgetGuards();
    $this->withToken($token)->getJson(usersUrl($this->realm).'?filter[email]=bob')
        ->assertOk()->assertJsonCount(1, 'data');
});

it('shows a user with their realm roles and refuses a user of another realm', function () {
    $user = User::factory()->for($this->realm)->create(['locale' => 'de', 'timezone' => 'Europe/Berlin']);
    $role = Role::factory()->for($this->realm)->create(['name' => 'Editor']);
    $user->roles()->attach($role);
    $stranger = User::factory()->create();
    $token = managementApiToken($this, ManagementScope::UsersRead);

    $this->withToken($token)->getJson(usersUrl($this->realm, $user->id))
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.locale', 'de')
        ->assertJsonPath('data.timezone', 'Europe/Berlin')
        ->assertJsonPath('data.mfa', false)
        ->assertJsonPath('data.roles.0.name', 'Editor');
    auth()->forgetGuards();
    $this->withToken($token)->getJson(usersUrl($this->realm, $stranger->id))->assertNotFound();
});

it('creates a user and invites them to choose a password', function () {
    Notification::fake();

    $this->withToken(managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite))
        ->postJson(usersUrl($this->realm), ['name' => 'Wanda Needle', 'email' => 'wanda@example.com', 'locale' => 'de'])
        ->assertCreated()
        ->assertJsonPath('data.email', 'wanda@example.com')
        ->assertJsonPath('data.locale', 'de')
        ->assertJsonPath('data.email_verified_at', null);

    $user = $this->realm->users()->where('email', 'wanda@example.com')->sole();
    Notification::assertSentTo($user, RealmResetPassword::class);
    expect(AdminEvent::query()->where('type', UserAdminEvent::UserCreated->value)->count())->toBe(1);
});

it('refuses a taken email, a weak password, an unknown locale and unknown fields', function (array $payload, string $field) {
    User::factory()->for($this->realm)->create(['email' => 'taken@example.com']);
    $this->realm->writeSettings(['password_min_length' => 12]);

    $this->withToken(managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite))
        ->postJson(usersUrl($this->realm), ['name' => 'Wanda', 'email' => 'wanda@example.com', ...$payload])
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'taken email' => [['email' => 'taken@example.com'], 'email'],
    'weak password' => [['password' => 'short'], 'password'],
    'unknown locale' => [['locale' => 'xx'], 'locale'],
    'bad timezone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
]);

it('updates only the given fields and records the changes', function () {
    $user = User::factory()->for($this->realm)->create(['name' => 'Ada', 'email' => 'ada@example.com', 'locale' => 'de']);

    $this->withToken(managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite))
        ->patchJson(usersUrl($this->realm, $user->id), ['name' => 'Ada Lovelace', 'verified' => false, 'locale' => null, 'timezone' => 'Europe/London'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Ada Lovelace')
        ->assertJsonPath('data.email', 'ada@example.com')
        ->assertJsonPath('data.email_verified_at', null)
        ->assertJsonPath('data.locale', null)
        ->assertJsonPath('data.timezone', 'Europe/London');

    $changes = AdminEvent::query()->where('type', UserAdminEvent::UserUpdated->value)->sole()->context['changes'] ?? [];
    expect(array_keys($changes))->toEqualCanonicalizing(['name', 'verified', 'locale', 'timezone']);
});

it('blocks, unblocks and deletes a user', function () {
    $user = User::factory()->for($this->realm)->create();
    $token = managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite);

    $this->withToken($token)->putJson(usersUrl($this->realm, "{$user->id}/block"))
        ->assertOk()->assertJsonPath('data.blocked_at', fn (?string $value): bool => $value !== null);
    expect($user->refresh()->isBlocked())->toBeTrue();
    auth()->forgetGuards();

    $this->withToken($token)->deleteJson(usersUrl($this->realm, "{$user->id}/block"))
        ->assertOk()->assertJsonPath('data.blocked_at', null);
    auth()->forgetGuards();

    $this->withToken($token)->deleteJson(usersUrl($this->realm, $user->id))->assertNoContent();

    expect(User::query()->whereKey($user->id)->exists())->toBeFalse()
        ->and(AdminEvent::query()->whereIn('type', [
            UserAdminEvent::UserBlocked->value,
            UserAdminEvent::UserUnblocked->value,
            UserAdminEvent::UserDeleted->value,
        ])->count())->toBe(3);
});

it('sends a password reset and resends the verification only to an unverified address', function () {
    Notification::fake();
    $unverified = User::factory()->unverified()->for($this->realm)->create();
    $verified = User::factory()->for($this->realm)->create();
    $token = managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite);

    $this->withToken($token)->postJson(usersUrl($this->realm, "{$verified->id}/password-reset"))->assertAccepted();
    auth()->forgetGuards();
    $this->withToken($token)->postJson(usersUrl($this->realm, "{$unverified->id}/verification"))->assertAccepted();
    auth()->forgetGuards();
    $this->withToken($token)->postJson(usersUrl($this->realm, "{$verified->id}/verification"))->assertConflict();

    Notification::assertSentTo($verified, RealmResetPassword::class);
    Notification::assertSentTo($unverified, RealmVerifyEmail::class);
    Notification::assertNotSentTo($verified, RealmVerifyEmail::class);
});

it('resets the second factors and ends the sessions of a user', function () {
    $user = User::factory()->withTwoFactor()->for($this->realm)->create();
    $token = managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite);

    $this->withToken($token)->deleteJson(usersUrl($this->realm, "{$user->id}/mfa"))
        ->assertOk()->assertJsonPath('data.mfa', false);
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson(usersUrl($this->realm, "{$user->id}/sessions"))->assertNoContent();

    expect(AdminEvent::query()->whereIn('type', [UserAdminEvent::UserMfaReset->value, UserAdminEvent::UserSessionsEnded->value])->count())->toBe(2);
});

it('lists and replaces the realm roles of a user', function () {
    $user = User::factory()->for($this->realm)->create();
    $editor = Role::factory()->for($this->realm)->create(['name' => 'Editor']);
    $viewer = Role::factory()->for($this->realm)->create(['name' => 'Viewer']);
    $user->roles()->attach($viewer);
    $token = managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite);

    $this->withToken($token)->putJson(usersUrl($this->realm, "{$user->id}/roles"), ['roles' => [$editor->id]])->assertNoContent();
    auth()->forgetGuards();
    $this->withToken($token)->getJson(usersUrl($this->realm, "{$user->id}/roles"))
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Editor');

    expect($user->roles()->pluck('roles.id')->all())->toBe([$editor->id]);
});

it('refuses tenant roles and roles of another realm as realm roles', function () {
    $user = User::factory()->for($this->realm)->create();
    $preset = Role::factory()->for($this->realm)->create(['kind' => RoleKind::TenantPreset]);
    $foreign = Role::factory()->create();

    foreach ([$preset, $foreign] as $role) {
        $this->withToken(managementApiToken($this, ManagementScope::RolesRead, ManagementScope::RolesWrite))
            ->putJson(usersUrl($this->realm, "{$user->id}/roles"), ['roles' => [$role->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('roles');
        auth()->forgetGuards();
    }

    expect($user->roles()->count())->toBe(0);
});

it('lists the tenants a user belongs to', function () {
    $user = User::factory()->for($this->realm)->create();
    $tenant = Tenant::factory()->for($this->realm)->create(['name' => 'Acme', 'slug' => 'acme']);
    Membership::factory()->for($tenant)->for($user)->create();

    $this->withToken(managementApiToken($this, ManagementScope::TenantsRead))
        ->getJson(usersUrl($this->realm, "{$user->id}/tenants"))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.tenant', $tenant->id)
        ->assertJsonPath('data.0.slug', 'acme');
});

it('creates a user with properties and merges a patch into them', function () {
    Notification::fake();
    $token = managementApiToken($this, ManagementScope::UsersRead, ManagementScope::UsersWrite);

    $id = $this->withToken($token)
        ->postJson(usersUrl($this->realm), ['name' => 'Wanda', 'email' => 'wanda@example.com', 'properties' => ['plan' => 'pro', 'seats' => 3]])
        ->assertCreated()
        ->assertJsonPath('data.properties.plan', 'pro')
        ->json('data.id');
    auth()->forgetGuards();

    $this->withToken($token)
        ->patchJson(usersUrl($this->realm, $id), ['properties' => ['seats' => null, 'flags' => ['beta' => true]]])
        ->assertOk()
        ->assertJsonPath('data.properties.flags.beta', true)
        ->assertJsonMissingPath('data.properties.seats');

    expect(User::query()->findOrFail((string) $id)->properties)->toBe(['plan' => 'pro', 'flags' => ['beta' => true]]);
});

it('refuses to block, delete or change the roles of the person behind the token', function () {
    provisionManagementApi();
    $scopes = [ManagementScope::UsersRead, ManagementScope::UsersWrite, ManagementScope::RolesRead, ManagementScope::RolesWrite];
    $admin = globalAdminWith(...$scopes);
    $token = $this->issueTokenFor($admin, scopes: array_column($scopes, 'value'), audience: [app(ManagementApi::class)->audience(ApiResource::Management)]);
    $master = Realm::master();

    $this->withToken($token)->putJson(usersUrl($master, "{$admin->id}/block"))->assertConflict();
    auth()->forgetGuards();
    $this->withToken($token)->deleteJson(usersUrl($master, $admin->id))->assertConflict();
    auth()->forgetGuards();
    $this->withToken($token)->putJson(usersUrl($master, "{$admin->id}/roles"), ['roles' => []])->assertConflict();

    expect($admin->refresh()->isBlocked())->toBeFalse()
        ->and($admin->roles()->count())->toBe(1);
});
