<?php
declare(strict_types=1);

namespace App\Tenants\Actions;

use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Roles\Enums\RoleKind;
use App\Shared\Audit\Audit;
use App\Tenants\Data\CreateTenantData;
use App\Tenants\Enums\TenantAdminEvent;
use App\Tenants\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use LogicException;
use Spatie\LaravelData\Optional;

final readonly class CreateTenant
{
    private const int SLUG_LENGTH = 48;

    /** The creator becomes its first member and holds the realm's owner presets in it. */
    public function handle(User $owner, string $name, bool $personal = false): Tenant
    {
        return $this->create($owner->realm, $name, $this->uniqueSlug($owner->realm, $name), $owner, $personal);
    }

    /** An administrator's tenant: its slug may be chosen, and it may start without a member. */
    public function fromData(Realm $realm, CreateTenantData $data): Tenant
    {
        $attributes = $data->toAttributes(only: ['name', 'slug', 'owner']);
        CreateTenantData::validate($attributes);
        Validator::make($attributes, [
            'slug' => [Rule::unique(Tenant::class, 'slug')->where('realm_id', $realm->id)],
            'owner' => [Rule::exists(User::class, 'id')->where('realm_id', $realm->id)],
        ])->validate();

        $owner = $data->owner instanceof Optional ? null : User::query()->whereKey($data->owner)->sole();
        $slug = $data->slug instanceof Optional ? $this->uniqueSlug($realm, $data->name) : $data->slug;

        return DB::transaction(function () use ($realm, $data, $slug, $owner): Tenant {
            $tenant = $this->create($realm, $data->name, $slug, $owner, personal: false);

            Audit::record(TenantAdminEvent::TenantCreated, $tenant, $realm, [
                'realm' => $realm->slug,
                'slug' => $tenant->slug,
                'name' => $tenant->name,
                'owner' => $owner?->email,
            ]);

            return $tenant;
        });
    }

    private function create(Realm $realm, string $name, string $slug, ?User $owner, bool $personal): Tenant
    {
        if (! $realm->hasTenancy()) {
            throw new LogicException("The realm [{$realm->slug}] has no tenancy.");
        }

        return DB::transaction(function () use ($realm, $owner, $name, $slug, $personal): Tenant {
            $tenant = $realm->tenants()->create([
                'name' => $name,
                'slug' => $slug,
                'personal' => $personal,
            ]);

            if ($owner instanceof User) {
                $membership = $tenant->memberships()->create(['user_id' => $owner->id]);
                $membership->roles()->sync($realm->roles()->where('kind', RoleKind::TenantOwner)->pluck('id')->all());
            }

            return $tenant;
        });
    }

    private function uniqueSlug(Realm $realm, string $name): string
    {
        $base = Str::limit(Str::slug($name), self::SLUG_LENGTH, '') ?: 'tenant';
        $slug = $base;

        while ($realm->tenants()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(6));
        }

        return $slug;
    }
}
