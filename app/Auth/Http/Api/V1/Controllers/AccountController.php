<?php
declare(strict_types=1);

namespace App\Auth\Http\Api\V1\Controllers;

use App\Auth\Actions\UpdateOwnAccount;
use App\Auth\Data\UpdateAccountData;
use App\Auth\Http\Api\V1\Resources\AccountData;
use App\Auth\Models\User;
use App\Shared\Auth\Support\RequestUser;
use Illuminate\Http\Request;
use Lock\Server\Shared\Protocol\OAuthServerException;

/**
 * Served on every realm's own host to a user token carrying the `account`
 * scope, whichever client it was issued to.
 */
final readonly class AccountController
{
    /**
     * Read the authenticated user
     *
     * Send a user access token of this realm that carries the `account` scope. Service tokens are rejected.
     */
    public function show(Request $request): AccountData
    {
        return AccountData::fromUser($this->user($request));
    }

    /**
     * Update the authenticated user
     *
     * Changes the name, the preferences and the properties. Fields left out retain their values; the email address and the sign-in methods cannot be changed here. Send a user access token of this realm that carries the `account` scope.
     */
    public function update(UpdateAccountData $data, Request $request, UpdateOwnAccount $update): AccountData
    {
        $user = $this->user($request);
        $update->handle($user, $data);

        return AccountData::fromUser($user->refresh());
    }

    private function user(Request $request): User
    {
        return RequestUser::of($request) ?? throw OAuthServerException::invalidToken();
    }
}
