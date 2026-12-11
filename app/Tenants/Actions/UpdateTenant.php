<?php
declare(strict_types=1);

namespace App\Tenants\Actions;

use App\Shared\Audit\Audit;
use App\Tenants\Data\UpdateTenantData;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final readonly class UpdateTenant
{
    public function handle(Tenant $tenant, UpdateTenantData $data): void
    {
        $attributes = $data->toAttributes(only: ['name', 'slug']);
        UpdateTenantData::validate($attributes);
        Validator::make($attributes, [
            'slug' => [Rule::unique(Tenant::class, 'slug')->where('realm_id', $tenant->realm_id)->ignore($tenant)],
        ])->validate();

        DB::transaction(function () use ($tenant, $attributes): void {
            $before = $tenant->only(['name', 'slug']);
            $tenant->fill($attributes)->save();
            $changes = [];

            foreach ($tenant->only(['name', 'slug']) as $key => $value) {
                if ($before[$key] !== $value) {
                    $changes[$key] = ['old' => $before[$key], 'new' => $value];
                }
            }

            if ($changes !== []) {
                Audit::record(TenantAdminEvent::TenantUpdated, $tenant, $tenant->realm, [
                    'realm' => $tenant->realm->slug,
                    'slug' => $tenant->slug,
                    'changes' => $changes,
                ]);
            }
        });
    }
}
