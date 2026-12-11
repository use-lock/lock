<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Resources;

use App\Roles\Models\Role;
use App\Shared\Data\Data;
use App\Tenants\Models\Membership;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class UserMembershipData extends Data
{
    /** @param list<array{id: string, name: string}> $roles */
    public function __construct(
        #[SpecProperty('The UUID of the tenant, used in this API’s paths.')]
        public string $tenant,
        #[SpecProperty('Slug that names the tenant in the `tenant:{slug}` scope.')]
        public string $slug,
        #[SpecProperty('Human readable name of the tenant.')]
        public string $name,
        #[SpecProperty('Roles the user holds in the tenant, sorted by name.')]
        public array $roles,
        #[SpecProperty('When the user joined the tenant.')]
        public ?CarbonImmutable $createdAt,
    ) {}

    public static function fromMembership(Membership $membership): self
    {
        return new self(
            tenant: $membership->tenant->id,
            slug: $membership->tenant->slug,
            name: $membership->tenant->name,
            roles: array_values($membership->roles->sortBy('name')->map(fn (Role $role): array => ['id' => $role->id, 'name' => $role->name])->all()),
            createdAt: $membership->created_at,
        );
    }
}
