<?php
declare(strict_types=1);

namespace App\Tenants\Actions;

use App\Auth\Models\User;
use App\Roles\Enums\RoleKind;
use App\Roles\Models\Role;
use App\Shared\Audit\Audit;
use App\Tenants\Data\UpdateMembershipData;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Membership;
use App\Tenants\Models\Tenant;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Adds the user to the tenant if they are not a member yet and replaces the
 * roles they hold in it. Only a role that counts inside this tenant can be
 * held there: a realm preset, or a role the tenant owns.
 */
final readonly class UpdateMembership
{
    public function handle(Tenant $tenant, User $user, UpdateMembershipData $data): Membership
    {
        $roles = $data->roles ?? [];

        Validator::make(['roles' => $roles], [
            'roles' => ['array'],
            'roles.*' => ['bail', 'string', 'uuid', 'distinct', Rule::exists(Role::class, 'id')->where(
                fn (Builder $query): Builder => $query->where('realm_id', $tenant->realm_id)->where(
                    fn (Builder $kinds): Builder => $kinds->whereIn('kind', [RoleKind::TenantPreset->value, RoleKind::TenantOwner->value])
                        ->orWhere(fn (Builder $own): Builder => $own->where('kind', RoleKind::Tenant->value)->where('tenant_id', $tenant->id)),
                ),
            )],
        ])->validate();

        return DB::transaction(function () use ($tenant, $user, $roles): Membership {
            $membership = $tenant->memberships()->firstOrCreate(['user_id' => $user->id]);
            $membership->roles()->sync($roles);
            $membership->load('roles');

            Audit::record(TenantAdminEvent::MemberUpdated, $tenant, $tenant->realm, [
                'realm' => $tenant->realm->slug,
                'slug' => $tenant->slug,
                'user' => $user->email,
                'roles' => $membership->roles->pluck('name')->sort()->values()->all(),
            ]);

            return $membership;
        });
    }
}
