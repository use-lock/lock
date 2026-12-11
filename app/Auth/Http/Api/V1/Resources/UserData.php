<?php
declare(strict_types=1);

namespace App\Auth\Http\Api\V1\Resources;

use App\Auth\Models\User;
use App\Roles\Models\Role;
use App\Shared\Data\Data;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class UserData extends Data
{
    /** @param list<array{id: string, name: string}> $roles */
    public function __construct(
        #[SpecProperty('The UUID of the user, used in this API’s paths.')]
        public string $id,
        #[SpecProperty('The slug of the realm the user belongs to.')]
        public string $realm,
        #[SpecProperty('Display name of the user.')]
        public string $name,
        #[SpecProperty('Email address of the user.')]
        public string $email,
        #[SpecProperty('When the email address was verified.')]
        public ?CarbonImmutable $emailVerifiedAt,
        #[SpecProperty('When the user was blocked. A blocked user cannot sign in.')]
        public ?CarbonImmutable $blockedAt,
        #[SpecProperty('Whether the user has a confirmed authenticator app or a passkey.')]
        public bool $mfa,
        #[SpecProperty('Preferred language.')]
        public ?string $locale,
        #[SpecProperty('Preferred IANA time zone.')]
        public ?string $timezone,
        #[SpecProperty('Realm-wide roles the user holds, sorted by name. Tenant roles are listed with the tenant memberships.')]
        public array $roles,
        #[SpecProperty('Free-form JSON object the user and administrators keep on the account.')]
        public object $properties,
        #[SpecProperty('When the user was created.')]
        public ?CarbonImmutable $createdAt,
        #[SpecProperty('When the user was last changed.')]
        public ?CarbonImmutable $updatedAt,
    ) {}

    public static function fromUser(User $user): self
    {
        $user->loadMissing(['realm', 'roles']);

        return new self(
            id: $user->id,
            realm: $user->realm->slug,
            name: $user->name,
            email: $user->email,
            emailVerifiedAt: $user->email_verified_at,
            blockedAt: $user->blocked_at,
            mfa: $user->hasSecondFactor(),
            locale: $user->locale,
            timezone: $user->timezone,
            roles: array_values($user->roles->sortBy('name')->map(fn (Role $role): array => ['id' => $role->id, 'name' => $role->name])->all()),
            properties: (object) ($user->properties ?? []),
            createdAt: $user->created_at,
            updatedAt: $user->updated_at,
        );
    }
}
