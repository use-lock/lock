<?php
declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\Data\UpdateUserData;
use App\Auth\Enums\UserAdminEvent;
use App\Auth\Models\User;
use App\Auth\Support\UserLocales;
use App\Auth\Support\UserProperties;
use App\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class UpdateRealmUser
{
    public function handle(User $user, string $name, string $email, bool $verified): void
    {
        $this->apply($user, ['name' => $name, 'email' => $email, 'verified' => $verified]);
    }

    /** Fields the payload leaves out retain their values. */
    public function fromData(User $user, UpdateUserData $data): void
    {
        $attributes = $data->toAttributes(only: ['name', 'email', 'verified', 'locale', 'timezone']);
        UpdateUserData::validate($attributes);
        Validator::make($attributes, [
            'email' => [Rule::unique(User::class, 'email')->where('realm_id', $user->realm_id)->ignore($user->id)],
            'locale' => ['nullable', Rule::in(UserLocales::all())],
        ])->validate();

        if (is_array($data->properties)) {
            $attributes['properties'] = UserProperties::merge($user->properties, $data->properties);
        }

        $this->apply($user, $attributes);
    }

    /** @param array<string, mixed> $attributes */
    private function apply(User $user, array $attributes): void
    {
        DB::transaction(function () use ($user, $attributes): void {
            $before = $this->snapshot($user);
            $propertiesBefore = $user->properties ?? [];

            $fill = array_intersect_key($attributes, array_flip(['name', 'email', 'locale', 'timezone', 'properties']));

            if (array_key_exists('verified', $attributes)) {
                $fill['email_verified_at'] = $attributes['verified'] === true ? ($user->email_verified_at ?? now()) : null;
            }

            $user->forceFill($fill)->save();

            $changes = [];

            foreach ($this->snapshot($user) as $field => $value) {
                if ($value !== $before[$field]) {
                    $changes[$field] = ['old' => $before[$field], 'new' => $value];
                }
            }

            if (($user->properties ?? []) !== $propertiesBefore) {
                $changes['properties'] = ['keys' => array_keys(array_merge($propertiesBefore, $user->properties ?? []))];
            }

            if ($changes !== []) {
                Audit::record(UserAdminEvent::UserUpdated, $user, context: ['changes' => $changes]);
            }
        });
    }

    /** @return array<string, mixed> */
    private function snapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'verified' => $user->hasVerifiedEmail(),
            'locale' => $user->locale,
            'timezone' => $user->timezone,
        ];
    }
}
