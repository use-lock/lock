<?php
declare(strict_types=1);

namespace App\Roles\Actions;

use App\Realms\Models\Realm;
use App\Roles\Enums\RoleAdminEvent;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Roles\Services\RoleRules;
use App\Shared\Audit\Audit;
use App\Tenants\Models\Tenant;
use Illuminate\Support\Facades\DB;

final readonly class CreateRole
{
    public function __construct(private RoleRules $rules) {}

    /**
     * @param  list<string>  $scopeIds
     * @param  list<string>  $resourceIds  resources the role grants every scope of
     */
    public function handle(
        Realm $realm,
        string $name,
        ?string $description,
        array $scopeIds,
        RoleKind $kind = RoleKind::Realm,
        ?Tenant $tenant = null,
        array $resourceIds = [],
    ): Role {
        $this->rules->ensurePlacement($realm, $kind, $tenant);

        return DB::transaction(function () use ($realm, $name, $description, $scopeIds, $kind, $tenant, $resourceIds): Role {
            $role = $realm->roles()->create([
                'name' => $name,
                'description' => $description,
                'kind' => $kind,
                'tenant_id' => $tenant?->id,
            ]);

            $role->scopes()->sync($this->rules->scopeIds($realm, $scopeIds));
            $role->resources()->sync($this->rules->resourceIds($realm, $resourceIds));

            Audit::record(RoleAdminEvent::RoleCreated, $role, $realm, [
                'realm' => $realm->slug,
                'name' => $role->name,
                'kind' => $kind->value,
                'tenant' => $tenant?->slug,
                'scopes' => $role->load('scopes')->scopeValues(),
            ]);

            return $role;
        });
    }
}
