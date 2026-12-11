<?php
declare(strict_types=1);

namespace App\Tenants\Actions;

use App\Shared\Audit\Audit;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Tenant;
use Illuminate\Support\Facades\DB;

/** Its memberships and the roles it owns go with it. */
final readonly class DeleteTenant
{
    public function handle(Tenant $tenant): void
    {
        DB::transaction(function () use ($tenant): void {
            $members = $tenant->memberships()->count();
            $tenant->delete();

            Audit::record(TenantAdminEvent::TenantDeleted, $tenant, $tenant->realm, [
                'realm' => $tenant->realm->slug,
                'slug' => $tenant->slug,
                'members-removed' => $members,
            ]);
        });
    }
}
