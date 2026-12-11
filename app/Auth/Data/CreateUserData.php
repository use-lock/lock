<?php
declare(strict_types=1);

namespace App\Auth\Data;

use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Timezone;
use Spatie\LaravelData\Optional;

final class CreateUserData extends ApiData
{
    /** @param Optional|array<string, mixed> $properties */
    public function __construct(
        #[SpecProperty('Display name of the user.')]
        #[Max(255)]
        public string $name,
        #[SpecProperty('Email address, unique within the realm.')]
        #[Email, Max(255)]
        public string $email,
        #[SpecProperty('Initial password, checked against the realm\'s password policy. Without one the user is invited by email to choose their own.')]
        public Optional|string $password = new Optional,
        #[SpecProperty('Whether the email address counts as verified.')]
        public bool $verified = false,
        #[SpecProperty('Preferred language, one of the locales Lock ships.')]
        public Optional|string $locale = new Optional,
        #[SpecProperty('Preferred IANA time zone.')]
        #[Timezone]
        public Optional|string $timezone = new Optional,
        #[SpecProperty('Free-form JSON object for the application\'s own user properties, at most 16 KB.')]
        public Optional|array $properties = new Optional,
    ) {}
}
