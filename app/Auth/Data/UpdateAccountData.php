<?php
declare(strict_types=1);

namespace App\Auth\Data;

use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Timezone;
use Spatie\LaravelData\Optional;

final class UpdateAccountData extends ApiData
{
    /** @param Optional|array<string, mixed> $properties */
    public function __construct(
        #[SpecProperty('Display name.')]
        #[Max(255)]
        public Optional|string $name = new Optional,
        #[SpecProperty('Preferred language, one of the locales Lock ships. `null` falls back to the default.')]
        public Optional|string|null $locale = new Optional,
        #[SpecProperty('Preferred IANA time zone. `null` falls back to the default.')]
        #[Timezone]
        public Optional|string|null $timezone = new Optional,
        #[SpecProperty('A JSON merge patch (RFC 7396) for the properties: keys set to `null` are removed, objects merge, other values replace.')]
        public Optional|array $properties = new Optional,
    ) {}
}
