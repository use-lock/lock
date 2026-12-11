<?php
declare(strict_types=1);

namespace App\Tenants\Data;

use App\Shared\Data\ApiData;
use App\Tenants\Support\TenantSlug;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Optional;

final class CreateTenantData extends ApiData
{
    public function __construct(
        #[SpecProperty('Human readable name of the tenant.')]
        #[Max(255)]
        public string $name,
        #[SpecProperty('Lowercase slug, unique within the realm, that names the tenant in the `tenant:{slug}` scope. Derived from the name when left out.')]
        #[Max(64), Regex(TenantSlug::PATTERN)]
        public Optional|string $slug = new Optional,
        #[SpecProperty('UUID of a user of the realm who becomes the first member and holds the realm\'s owner presets in the tenant.')]
        #[Uuid]
        public Optional|string $owner = new Optional,
    ) {}
}
