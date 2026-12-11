<?php
declare(strict_types=1);

namespace App\Roles\Data;

use App\Roles\Enums\RoleKind;
use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Optional;

final class CreateRoleData extends ApiData
{
    /**
     * @param  array<int, string>|Optional  $scopes
     * @param  array<int, string>|Optional  $resources
     */
    public function __construct(
        #[SpecProperty('Name of the role, unique within the realm, or within its tenant for a tenant role.')]
        #[Max(255)]
        public string $name,
        #[SpecProperty('What the role is for.')]
        #[Max(1000)]
        public Optional|string|null $description = new Optional,
        #[SpecProperty('Where the role applies: `realm` across the realm, `tenant_preset` in every tenant, `tenant_owner` in every tenant and given to its creator, `tenant` in one tenant. The tenant kinds need a realm with tenancy.')]
        public Optional|RoleKind $kind = new Optional,
        #[SpecProperty('UUID of the tenant a `tenant` role belongs to.')]
        #[Uuid]
        public Optional|string $tenant = new Optional,
        #[SpecProperty('Scope values of the realm\'s resources the role grants.')]
        public Optional|array $scopes = new Optional,
        #[SpecProperty('UUIDs of the realm\'s resources the role grants every scope of, including scopes declared later.')]
        public Optional|array $resources = new Optional,
    ) {}
}
