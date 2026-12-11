<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Controllers;

use App\Realms\Models\Realm;
use App\Tenants\Actions\CreateTenant;
use App\Tenants\Actions\DeleteTenant;
use App\Tenants\Actions\UpdateTenant;
use App\Tenants\Data\CreateTenantData;
use App\Tenants\Data\UpdateTenantData;
use App\Tenants\Http\Api\V1\Resources\TenantData;
use App\Tenants\Models\Tenant;
use Bambamboole\Spectacular\QueryBuilder;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response;
use Spatie\LaravelData\PaginatedDataCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class TenantController
{
    public function __construct(
        private CreateTenant $createTenant,
        private UpdateTenant $updateTenant,
        private DeleteTenant $deleteTenant,
    ) {}

    /**
     * List the tenants of a realm
     *
     * @return PaginatedDataCollection<array-key, TenantData>
     */
    public function index(Realm $realm): PaginatedDataCollection
    {
        $tenants = QueryBuilder::for($realm->tenants()->with('realm')->withCount('memberships')->getQuery())
            ->allowedFilters(AllowedFilter::partial('name'), AllowedFilter::exact('slug'), AllowedFilter::exact('personal'))
            ->allowedSorts('name', 'slug', 'created_at')
            ->defaultSort('name')
            ->apiPaginate();

        return TenantData::collect($tenants, PaginatedDataCollection::class);
    }

    /**
     * Show a tenant
     */
    public function show(Realm $realm, string $tenant): TenantData
    {
        return TenantData::fromTenant($this->tenant($realm, $tenant));
    }

    /**
     * Create a tenant
     *
     * Only a realm with tenancy has tenants. An owner becomes the first member and holds the realm's owner presets.
     */
    #[IgnoreResponse(200)]
    #[Response(201, type: TenantData::class)]
    public function store(CreateTenantData $data, Realm $realm): SymfonyResponse
    {
        abort_unless($realm->hasTenancy(), SymfonyResponse::HTTP_CONFLICT, 'The realm has no tenancy.');

        $tenant = $this->createTenant->fromData($realm, $data);

        return TenantData::fromTenant($tenant)->toResponse(request())->setStatusCode(SymfonyResponse::HTTP_CREATED);
    }

    /**
     * Update a tenant
     *
     * Fields left out retain their values.
     */
    public function update(UpdateTenantData $data, Realm $realm, string $tenant): TenantData
    {
        $tenant = $this->tenant($realm, $tenant);
        $this->updateTenant->handle($tenant, $data);

        return TenantData::fromTenant($tenant->refresh());
    }

    /**
     * Delete a tenant
     *
     * Its memberships and the roles it owns are deleted with it.
     */
    public function destroy(Realm $realm, string $tenant): SymfonyResponse
    {
        $this->deleteTenant->handle($this->tenant($realm, $tenant));

        return response()->noContent();
    }

    private function tenant(Realm $realm, string $tenant): Tenant
    {
        return $realm->tenants()->whereKey($tenant)->firstOrFail();
    }
}
