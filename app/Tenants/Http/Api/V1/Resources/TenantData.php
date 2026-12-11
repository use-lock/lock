<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Resources;

use App\Shared\Data\Data;
use App\Tenants\Models\Tenant;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class TenantData extends Data
{
    public function __construct(
        #[SpecProperty('The UUID of the tenant, used in this API’s paths.')]
        public string $id,
        #[SpecProperty('The slug of the realm the tenant belongs to.')]
        public string $realm,
        #[SpecProperty('Slug that names the tenant in the `tenant:{slug}` scope.')]
        public string $slug,
        #[SpecProperty('Human readable name of the tenant.')]
        public string $name,
        #[SpecProperty('Whether the tenant was created for a user at registration.')]
        public bool $personal,
        #[SpecProperty('How many users belong to the tenant.')]
        public int $members,
        #[SpecProperty('When the tenant was created.')]
        public ?CarbonImmutable $createdAt,
        #[SpecProperty('When the tenant was last changed.')]
        public ?CarbonImmutable $updatedAt,
    ) {}

    public static function fromTenant(Tenant $tenant): self
    {
        return new self(
            id: $tenant->id,
            realm: $tenant->realm->slug,
            slug: $tenant->slug,
            name: $tenant->name,
            personal: $tenant->personal,
            members: $tenant->memberships_count ?? $tenant->memberships()->count(),
            createdAt: $tenant->created_at,
            updatedAt: $tenant->updated_at,
        );
    }
}
