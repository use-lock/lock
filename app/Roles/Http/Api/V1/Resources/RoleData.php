<?php
declare(strict_types=1);

namespace App\Roles\Http\Api\V1\Resources;

use App\Admin\ManagementApi;
use App\Resources\Models\Resource;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Shared\Data\Data;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class RoleData extends Data
{
    /**
     * @param  list<string>  $scopes
     * @param  list<string>  $resources
     */
    public function __construct(
        #[SpecProperty('The UUID of the role, used in this API’s paths.')]
        public string $id,
        #[SpecProperty('The slug of the realm the role belongs to.')]
        public string $realm,
        #[SpecProperty('Name of the role.')]
        public string $name,
        #[SpecProperty('What the role is for.')]
        public ?string $description,
        #[SpecProperty('Where the role applies.')]
        public RoleKind $kind,
        #[SpecProperty('UUID of the tenant a `tenant` role belongs to.')]
        public ?string $tenant,
        #[SpecProperty('Scope values the role grants, sorted.')]
        public array $scopes,
        #[SpecProperty('UUIDs of the resources the role grants every scope of.')]
        public array $resources,
        #[SpecProperty('Whether the role is reconciled on deploy and cannot be changed through this API.')]
        public bool $protected,
        #[SpecProperty('When the role was created.')]
        public ?CarbonImmutable $createdAt,
        #[SpecProperty('When the role was last changed.')]
        public ?CarbonImmutable $updatedAt,
    ) {}

    public static function fromRole(Role $role): self
    {
        $scopes = $role->scopeValues();
        sort($scopes);

        return new self(
            id: $role->id,
            realm: $role->realm->slug,
            name: $role->name,
            description: $role->description,
            kind: $role->kind,
            tenant: $role->tenant_id,
            scopes: $scopes,
            resources: array_values($role->resources->sortBy('identifier')->map(fn (Resource $resource): string => $resource->id)->all()),
            protected: app(ManagementApi::class)->ownsRole($role),
            createdAt: $role->created_at,
            updatedAt: $role->updated_at,
        );
    }
}
