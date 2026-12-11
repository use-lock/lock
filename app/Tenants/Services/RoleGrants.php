<?php
declare(strict_types=1);

namespace App\Tenants\Services;

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Resources\Models\Resource;
use App\Resources\Models\ResourceScope;
use App\Roles\Models\Role;
use App\Tenants\Models\Membership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final readonly class RoleGrants
{
    /**
     * The scopes the user's realm-wide roles grant, plus the ones their roles
     * in the active tenant grant. A role grants its own scopes and every scope
     * of the resources it holds whole.
     *
     * @return list<string>
     */
    public function scopes(User $user, ?Membership $membership): array
    {
        /** @var Collection<int, Role> $roles */
        $roles = $user->roles()->realmWide()->with(['scopes', 'resources.scopes'])->get();

        if ($membership instanceof Membership) {
            $roles = $roles->merge($membership->roles);
        }

        return array_values(array_unique($roles->flatMap(fn (Role $role): array => [
            ...$role->scopeValues(),
            ...$role->resources->flatMap(fn (Resource $resource): array => $resource->scopes->map(fn (ResourceScope $scope): string => $scope->value)->all())->all(),
        ])->all()));
    }

    /**
     * Every scope the realm's resources declare. In a realm with tenancy only a
     * role hands these out.
     *
     * @return list<string>
     */
    public function roleBound(Realm $realm): array
    {
        /** @var list<string> */
        return ResourceScope::query()
            ->whereHas('resource', fn (Builder $resource): Builder => $resource->where('realm_id', $realm->id))
            ->pluck('value')
            ->unique()
            ->values()
            ->all();
    }
}
