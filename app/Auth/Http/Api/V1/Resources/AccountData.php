<?php
declare(strict_types=1);

namespace App\Auth\Http\Api\V1\Resources;

use App\Auth\Models\User;
use App\Shared\Data\Data;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class AccountData extends Data
{
    public function __construct(
        #[SpecProperty('The subject identifier of the user.')]
        public string $id,
        #[SpecProperty('The slug of the realm the user belongs to.')]
        public string $realm,
        #[SpecProperty('Display name.')]
        public string $name,
        #[SpecProperty('Email address.')]
        public string $email,
        #[SpecProperty('When the email address was verified.')]
        public ?CarbonImmutable $emailVerifiedAt,
        #[SpecProperty('Preferred language.')]
        public ?string $locale,
        #[SpecProperty('Preferred IANA time zone.')]
        public ?string $timezone,
        #[SpecProperty('Free-form JSON object the user and administrators keep on the account.')]
        public object $properties,
        #[SpecProperty('When the user was created.')]
        public ?CarbonImmutable $createdAt,
        #[SpecProperty('When the user was last changed.')]
        public ?CarbonImmutable $updatedAt,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(
            id: $user->id,
            realm: $user->realm->slug,
            name: $user->name,
            email: $user->email,
            emailVerifiedAt: $user->email_verified_at,
            locale: $user->locale,
            timezone: $user->timezone,
            properties: (object) ($user->properties ?? []),
            createdAt: $user->created_at,
            updatedAt: $user->updated_at,
        );
    }
}
