<?php
declare(strict_types=1);

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Resources\Support\ResourceScopeCatalog;
use App\Shared\Auth\AccountScope;

use function Tests\Helpers\realmClient;
use function Tests\Helpers\realmUrl;
use function Tests\Helpers\tenancyRealm;

/** @param list<string> $scopes */
function accountToken(Realm $realm, User $user, array $scopes = [AccountScope::NAME]): string
{
    return $realm->runAsCurrent(fn (): string => test()->issueTokenFor($user, realmClient($realm), $scopes));
}

beforeEach(function () {
    $this->realm = tenancyRealm(tenantOnRegistration: false);
    $this->user = User::factory()->for($this->realm)->create(['name' => 'Ada', 'properties' => ['theme' => 'dark', 'nav' => ['pinned' => ['a']]]]);
});

it('serves the account scope in every realm', function () {
    expect($this->realm->runAsCurrent(fn (): array => app(ResourceScopeCatalog::class)->scopes([])))->toHaveKey(AccountScope::NAME)
        ->and(Realm::master()->runAsCurrent(fn (): array => app(ResourceScopeCatalog::class)->scopes([])))->toHaveKey(AccountScope::NAME);
});

it('reads the own account with the account scope only', function () {
    $this->getJson(realmUrl($this->realm, '/api/v1/me'))->assertUnauthorized();

    $this->withToken(accountToken($this->realm, $this->user, ['openid']))
        ->getJson(realmUrl($this->realm, '/api/v1/me'))
        ->assertForbidden();
    auth()->forgetGuards();

    $this->withToken(accountToken($this->realm, $this->user))
        ->getJson(realmUrl($this->realm, '/api/v1/me'))
        ->assertOk()
        ->assertJsonPath('data.id', $this->user->id)
        ->assertJsonPath('data.realm', $this->realm->slug)
        ->assertJsonPath('data.properties.theme', 'dark');
});

it('merges a patch into the properties and changes the preferences', function () {
    $this->withToken(accountToken($this->realm, $this->user))
        ->patchJson(realmUrl($this->realm, '/api/v1/me'), [
            'name' => 'Ada Lovelace',
            'timezone' => 'Europe/London',
            'properties' => ['theme' => null, 'nav' => ['collapsed' => true], 'onboarded' => true],
        ])
        ->assertOk()
        ->assertJsonPath('data.name', 'Ada Lovelace')
        ->assertJsonPath('data.timezone', 'Europe/London');

    expect($this->user->refresh()->properties)->toBe([
        'nav' => ['pinned' => ['a'], 'collapsed' => true],
        'onboarded' => true,
    ]);
});

it('refuses to change the email address, a list as properties and oversized properties', function (array $payload, string $field) {
    $this->withToken(accountToken($this->realm, $this->user))
        ->patchJson(realmUrl($this->realm, '/api/v1/me'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect($this->user->refresh()->properties)->toBe(['theme' => 'dark', 'nav' => ['pinned' => ['a']]]);
})->with([
    'email' => [['email' => 'new@example.com'], 'email'],
    'list' => [['properties' => [1, 2, 3]], 'properties'],
    'oversized' => [['properties' => ['blob' => str_repeat('x', 17000)]], 'properties'],
]);

it('only answers a token of the realm it is addressed to', function () {
    $other = User::factory()->for(Realm::master())->create();

    $this->withToken(accountToken(Realm::master(), $other))
        ->getJson(realmUrl($this->realm, '/api/v1/me'))
        ->assertUnauthorized();
});

it('releases the properties through userinfo with the account scope', function () {
    $this->withToken(accountToken($this->realm, $this->user, ['openid', AccountScope::NAME]))
        ->getJson(realmUrl($this->realm, '/oauth/userinfo'))
        ->assertOk()
        ->assertJsonPath('properties.theme', 'dark');
    auth()->forgetGuards();

    $this->withToken(accountToken($this->realm, $this->user, ['openid']))
        ->getJson(realmUrl($this->realm, '/oauth/userinfo'))
        ->assertOk()
        ->assertJsonMissingPath('properties');
});
