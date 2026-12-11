<?php
declare(strict_types=1);

namespace App\Roles\Http\Api\V1\Controllers;

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Roles\Actions\SyncUserRoles;
use App\Roles\Data\SyncUserRolesData;
use App\Roles\Http\Api\V1\Resources\RoleData;
use App\Shared\Auth\Support\RequestUser;
use Bambamboole\Spectacular\QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\PaginatedDataCollection;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class UserRoleController
{
    /**
     * List the realm-wide roles of a user
     *
     * Roles a user holds in a tenant are listed with the tenant's members.
     *
     * @return PaginatedDataCollection<array-key, RoleData>
     */
    public function index(Realm $realm, string $user): PaginatedDataCollection
    {
        $roles = QueryBuilder::for($this->user($realm, $user)->roles()->with(['realm', 'scopes', 'resources'])->getQuery())
            ->allowedSorts('name', 'created_at')
            ->defaultSort('name')
            ->apiPaginate();

        return RoleData::collect($roles, PaginatedDataCollection::class);
    }

    /**
     * Replace the realm-wide roles of a user
     *
     * Only realm-wide roles of the user's realm can be assigned. A person cannot change their own roles.
     */
    public function update(SyncUserRolesData $data, Request $request, SyncUserRoles $sync, Realm $realm, string $user): SymfonyResponse
    {
        $user = $this->user($realm, $user);

        abort_if(RequestUser::of($request)?->is($user) === true, SymfonyResponse::HTTP_CONFLICT, 'A person cannot change their own roles.');

        $roleIds = array_values(array_unique(array_map(strval(...), $data->roles ?? [])));

        if ($realm->roles()->realmWide()->whereKey($roleIds)->count() !== count($roleIds)) {
            throw ValidationException::withMessages(['roles' => [__('validation.exists', ['attribute' => 'roles'])]]);
        }

        $sync->handle($user, $roleIds);

        return response()->noContent();
    }

    private function user(Realm $realm, string $user): User
    {
        return $realm->users()->whereKey($user)->firstOrFail();
    }
}
