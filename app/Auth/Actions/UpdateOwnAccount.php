<?php
declare(strict_types=1);

namespace App\Auth\Actions;

use App\Auth\Data\UpdateAccountData;
use App\Auth\Models\User;
use App\Auth\Support\UserLocales;
use App\Auth\Support\UserProperties;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * What a person may change about themself with a token: never the email
 * address or anything that decides how they sign in.
 */
final class UpdateOwnAccount
{
    public function handle(User $user, UpdateAccountData $data): void
    {
        $attributes = $data->toAttributes(only: ['name', 'locale', 'timezone']);
        UpdateAccountData::validate($attributes);
        Validator::make($attributes, [
            'locale' => ['nullable', Rule::in(UserLocales::all())],
        ])->validate();

        if (is_array($data->properties)) {
            $attributes['properties'] = UserProperties::merge($user->properties, $data->properties);
        }

        DB::transaction(fn () => $user->forceFill($attributes)->save());
    }
}
