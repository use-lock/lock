<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Resources;

use App\Roles\Models\Role;
use App\Shared\Data\Data;
use App\Tenants\Models\Membership;
use Bambamboole\Spectacular\Attributes\SpecProperty;
use Carbon\CarbonImmutable;

final class TenantMemberData extends Data
{
    /** @param array<int, array{id: string, name: string}> $roles */
    public function __construct(
        #[SpecProperty('The UUID of the user, used in this API’s paths.')]
        public string $user,
        #[SpecProperty('Email address of the user.')]
        public string $email,
        #[SpecProperty('Display name of the user.')]
        public string $name,
        #[SpecProperty('Roles the user holds in the tenant, sorted by name.')]
        public array $roles,
        #[SpecProperty('When the user joined the tenant.')]
        public ?CarbonImmutable $createdAt,
    ) {}

    public static function fromMembership(Membership $membership): self
    {
        return new self(
            user: $membership->user->id,
            email: $membership->user->email,
            name: $membership->user->name,
            roles: $membership->roles->sortBy('name')->map(fn (Role $role): array => ['id' => $role->id, 'name' => $role->name])->values()->all(),
            createdAt: $membership->created_at,
        );
    }
}
