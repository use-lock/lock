<?php
declare(strict_types=1);

namespace App\Roles\Data;

use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

final class UpdateRoleData extends ApiData
{
    /**
     * @param  array<int, string>|Optional  $scopes
     * @param  array<int, string>|Optional  $resources
     */
    public function __construct(
        #[SpecProperty('Name of the role.')]
        #[Max(255)]
        public Optional|string $name = new Optional,
        #[SpecProperty('What the role is for.')]
        #[Max(1000)]
        public Optional|string|null $description = new Optional,
        #[SpecProperty('Scope values the role grants. Replaces the current set.')]
        public Optional|array $scopes = new Optional,
        #[SpecProperty('UUIDs of resources the role grants every scope of. Replaces the current set.')]
        public Optional|array $resources = new Optional,
    ) {}
}
