<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Controllers;

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Tenants\Actions\RemoveMembership;
use App\Tenants\Actions\UpdateMembership;
use App\Tenants\Data\UpdateMembershipData;
use App\Tenants\Http\Api\V1\Resources\TenantMemberData;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use Bambamboole\Spectacular\QueryBuilder;
use Spatie\LaravelData\PaginatedDataCollection;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class TenantMemberController
{
    public function __construct(
        private UpdateMembership $updateMembership,
        private RemoveMembership $removeMembership,
    ) {}

    /**
     * List the members of a tenant
     *
     * @return PaginatedDataCollection<array-key, TenantMemberData>
     */
    public function index(Realm $realm, string $tenant): PaginatedDataCollection
    {
        $members = QueryBuilder::for($this->tenant($realm, $tenant)->memberships()->with(['user', 'roles'])->getQuery())
            ->allowedSorts('created_at')
            ->defaultSort('created_at')
            ->apiPaginate();

        return TenantMemberData::collect($members, PaginatedDataCollection::class);
    }

    /**
     * Show a member of a tenant
     */
    public function show(Realm $realm, string $tenant, string $user): TenantMemberData
    {
        return TenantMemberData::fromMembership($this->membership($this->tenant($realm, $tenant), $user));
    }

    /**
     * Add a member or replace their roles
     *
     * The user must belong to the realm. The roles replace the ones the member holds in the tenant.
     */
    public function update(UpdateMembershipData $data, Realm $realm, string $tenant, string $user): TenantMemberData
    {
        $tenant = $this->tenant($realm, $tenant);
        $user = $realm->users()->whereKey($user)->firstOrFail();

        return TenantMemberData::fromMembership($this->updateMembership->handle($tenant, $user, $data)->load('user'));
    }

    /**
     * Remove a member from a tenant
     */
    public function destroy(Realm $realm, string $tenant, string $user): SymfonyResponse
    {
        $this->removeMembership->handle($this->membership($this->tenant($realm, $tenant), $user));

        return response()->noContent();
    }

    private function membership(Tenant $tenant, string $user): Membership
    {
        return $tenant->memberships()->where('user_id', $user)->with(['user', 'roles', 'tenant.realm'])->firstOrFail();
    }

    private function tenant(Realm $realm, string $tenant): Tenant
    {
        return $realm->tenants()->whereKey($tenant)->firstOrFail();
    }
}
