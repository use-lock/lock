<?php
declare(strict_types=1);

namespace App\Roles\Http\Api\V1\Controllers;

use App\Admin\ManagementApi;
use App\Realms\Models\Realm;
use App\Resources\Models\ResourceScope;
use App\Roles\Actions\CreateRole;
use App\Roles\Actions\DeleteRole;
use App\Roles\Actions\UpdateRole;
use App\Roles\Data\CreateRoleData;
use App\Roles\Data\UpdateRoleData;
use App\Roles\Enums\RoleKind;
use App\Roles\Http\Api\V1\Resources\RoleData;
use App\Roles\Models\Role;
use App\Roles\Services\RoleRules;
use App\Tenants\Models\Tenant;
use Bambamboole\Spectacular\QueryBuilder;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\PaginatedDataCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class RoleController
{
    public function __construct(
        private CreateRole $createRole,
        private UpdateRole $updateRole,
        private DeleteRole $deleteRole,
        private RoleRules $rules,
        private ManagementApi $api,
    ) {}

    /**
     * List the roles of a realm
     *
     * Includes the realm's tenant presets and the roles its tenants own.
     *
     * @return PaginatedDataCollection<array-key, RoleData>
     */
    public function index(Realm $realm): PaginatedDataCollection
    {
        $roles = QueryBuilder::for($realm->roles()->with(['realm', 'scopes', 'resources'])->getQuery())
            ->allowedFilters(AllowedFilter::partial('name'), AllowedFilter::exact('kind'), AllowedFilter::exact('tenant', 'tenant_id'))
            ->allowedSorts('name', 'created_at')
            ->defaultSort('name')
            ->apiPaginate();

        return RoleData::collect($roles, PaginatedDataCollection::class);
    }

    /**
     * Show a role
     */
    public function show(Realm $realm, string $role): RoleData
    {
        return RoleData::fromRole($this->role($realm, $role));
    }

    /**
     * Create a role
     */
    #[IgnoreResponse(200)]
    #[Response(201, type: RoleData::class)]
    public function store(CreateRoleData $data, Realm $realm): SymfonyResponse
    {
        $tenant = $data->tenant instanceof Optional ? null : $realm->tenants()->whereKey($data->tenant)->first()
            ?? throw ValidationException::withMessages(['tenant' => [__('validation.exists', ['attribute' => 'tenant'])]]);
        $kind = $data->kind instanceof Optional ? RoleKind::Realm : $data->kind;
        $this->ensureUniqueName($realm, $data->name, $tenant);

        $role = $this->createRole->handle(
            $realm,
            $data->name,
            $data->description instanceof Optional ? null : $data->description,
            $this->rules->scopeIdsForValues($realm, $data->scopes instanceof Optional ? [] : array_values($data->scopes)),
            $kind,
            $tenant,
            $data->resources instanceof Optional ? [] : array_values($data->resources),
        );

        return RoleData::fromRole($role->load(['realm', 'scopes', 'resources']))->toResponse(request())->setStatusCode(SymfonyResponse::HTTP_CREATED);
    }

    /**
     * Update a role
     *
     * Fields left out retain their values. A role's kind and tenant never change. The built-in management roles are protected.
     */
    public function update(UpdateRoleData $data, Realm $realm, string $role): RoleData
    {
        $role = $this->role($realm, $role);
        $this->guardProtected($role);

        if (! $data->name instanceof Optional && $data->name !== $role->name) {
            $this->ensureUniqueName($realm, $data->name, $role->tenant);
        }

        $this->updateRole->handle(
            $role,
            $data->name instanceof Optional ? $role->name : $data->name,
            $data->description instanceof Optional ? $role->description : $data->description,
            $data->scopes instanceof Optional ? array_values($role->scopes->map(fn (ResourceScope $scope): string => $scope->id)->all()) : $this->rules->scopeIdsForValues($realm, array_values($data->scopes)),
            $data->resources instanceof Optional ? null : array_values($data->resources),
        );

        return RoleData::fromRole($role->refresh()->load(['realm', 'scopes', 'resources']));
    }

    /**
     * Delete a role
     *
     * Users and tenant members holding it lose it. The built-in management roles cannot be deleted.
     */
    public function destroy(Realm $realm, string $role): SymfonyResponse
    {
        $role = $this->role($realm, $role);
        $this->guardProtected($role);
        $this->deleteRole->handle($role);

        return response()->noContent();
    }

    private function role(Realm $realm, string $role): Role
    {
        return $realm->roles()->with(['realm', 'scopes', 'resources', 'tenant'])->whereKey($role)->firstOrFail();
    }

    private function guardProtected(Role $role): void
    {
        abort_if($this->api->ownsRole($role), SymfonyResponse::HTTP_FORBIDDEN, 'Built-in roles cannot be changed.');
    }

    private function ensureUniqueName(Realm $realm, string $name, ?Tenant $tenant): void
    {
        $taken = $realm->roles()->where('name', $name)->where('tenant_id', $tenant?->id)->exists();

        if ($taken) {
            throw ValidationException::withMessages(['name' => [__('validation.unique', ['attribute' => 'name'])]]);
        }
    }
}
