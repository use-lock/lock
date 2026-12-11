<?php
declare(strict_types=1);

namespace App\Tenants\Actions;

use App\Shared\Audit\Audit;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Membership;
use Illuminate\Support\Facades\DB;

final readonly class RemoveMembership
{
    public function handle(Membership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            $membership->delete();

            Audit::record(TenantAdminEvent::MemberRemoved, $membership->tenant, $membership->tenant->realm, [
                'realm' => $membership->tenant->realm->slug,
                'slug' => $membership->tenant->slug,
                'user' => $membership->user->email,
            ]);
        });
    }
}
