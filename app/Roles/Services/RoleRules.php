<?php
declare(strict_types=1);

namespace App\Roles\Services;

use App\Admin\ManagementApi;
use App\Realms\Models\Realm;
use App\Resources\Models\Resource;
use App\Resources\Models\ResourceScope;
use App\Roles\Enums\RoleKind;
use App\Tenants\Models\Tenant;
use App\Roles\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use LogicException;

final readonly class RoleRules
{
    public function __construct(private ManagementApi $api) {}

    public function ensureMutable(Role $role): void
    {
        if ($this->api->ownsRole($role)) {
            throw new LogicException('Protected roles are reconciled by app:deploy and cannot be changed here.');
        }
    }

    /**
     * @param  list<string>  $scopeIds
     * @return list<string>
     */
    public function scopeIds(Realm $realm, array $scopeIds): array
    {
        $scopeIds = array_values(array_unique($scopeIds));
        $owned = ResourceScope::query()->whereIn('id', $scopeIds)
            ->whereHas('resource', fn (Builder $query) => $query->where('realm_id', $realm->id))
            ->pluck('id')->all();

        if (count($owned) !== count($scopeIds)) {
            throw ValidationException::withMessages(['scope_ids' => [__('validation.exists', ['attribute' => 'scope_ids'])]]);
        }

        return $scopeIds;
    }

    /**
     * The rows behind scope values of the realm's resources. A value two
     * resources declare names both rows.
     *
     * @param  list<string>  $values
     * @return list<string>
     */
    public function scopeIdsForValues(Realm $realm, array $values): array
    {
        $values = array_values(array_unique($values));
        $rows = ResourceScope::query()->whereIn('value', $values)
            ->whereHas('resource', fn (Builder $query) => $query->where('realm_id', $realm->id))
            ->get(['id', 'value']);

        if ($rows->pluck('value')->unique()->count() !== count($values)) {
            throw ValidationException::withMessages(['scopes' => [__('validation.exists', ['attribute' => 'scopes'])]]);
        }

        /** @var list<string> */
        return $rows->pluck('id')->all();
    }

    /**
     * @param  list<string>  $resourceIds
     * @return list<string>
     */
    public function resourceIds(Realm $realm, array $resourceIds): array
    {
        $resourceIds = array_values(array_unique($resourceIds));
        $owned = Resource::query()->whereIn('id', $resourceIds)->where('realm_id', $realm->id)->count();

        if ($owned !== count($resourceIds)) {
            throw ValidationException::withMessages(['resources' => [__('validation.exists', ['attribute' => 'resources'])]]);
        }

        return $resourceIds;
    }

    /**
     * A tenant role belongs to exactly one tenant of the realm; every other
     * kind belongs to none, and the tenant kinds need a realm with tenancy.
     */
    public function ensurePlacement(Realm $realm, RoleKind $kind, ?Tenant $tenant): void
    {
        $error = match (true) {
            $kind->appliesInTenants() && ! $realm->hasTenancy() => ['kind', 'The realm has no tenancy.'],
            $kind->belongsToOneTenant() && ! $tenant instanceof Tenant => ['tenant', 'A tenant role needs its tenant.'],
            ! $kind->belongsToOneTenant() && $tenant instanceof Tenant => ['tenant', 'Only a tenant role belongs to a tenant.'],
            $tenant instanceof Tenant && $tenant->realm_id !== $realm->id => ['tenant', 'The tenant belongs to another realm.'],
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages([$error[0] => [$error[1]]]);
        }
    }
}
