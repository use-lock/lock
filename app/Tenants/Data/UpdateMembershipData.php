<?php
declare(strict_types=1);

namespace App\Tenants\Data;

use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;

final class UpdateMembershipData extends ApiData
{
    /** @param array<int, string>|null $roles */
    public function __construct(
        #[SpecProperty('UUIDs of the roles the member holds in the tenant: the realm\'s tenant presets and owner presets, or roles of this tenant. Replaces the current set; left out or empty, the member holds no role.')]
        public ?array $roles = null,
    ) {}
}
