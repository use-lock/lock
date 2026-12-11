<?php
declare(strict_types=1);

namespace App\Tenants\Http\Api\V1\Controllers;

use App\Realms\Models\Realm;
use App\Tenants\Http\Api\V1\Resources\UserMembershipData;
use Bambamboole\Spectacular\QueryBuilder;
use Spatie\LaravelData\PaginatedDataCollection;

final readonly class UserTenantController
{
    /**
     * List the tenants a user belongs to
     *
     * @return PaginatedDataCollection<array-key, UserMembershipData>
     */
    public function index(Realm $realm, string $user): PaginatedDataCollection
    {
        $user = $realm->users()->whereKey($user)->firstOrFail();
        $memberships = QueryBuilder::for($user->memberships()->with(['tenant', 'roles'])->getQuery())
            ->allowedSorts('created_at')
            ->defaultSort('created_at')
            ->apiPaginate();

        return UserMembershipData::collect($memberships, PaginatedDataCollection::class);
    }
}
