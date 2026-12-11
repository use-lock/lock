<?php
declare(strict_types=1);

namespace App\Auth\Http\Api\V1\Controllers;

use App\Auth\Actions\BlockUser;
use App\Auth\Actions\CreateRealmUser;
use App\Auth\Actions\DeleteUser;
use App\Auth\Actions\EndUserSessions;
use App\Auth\Actions\ResendUserVerification;
use App\Auth\Actions\ResetUserMfa;
use App\Auth\Actions\SendUserPasswordReset;
use App\Auth\Actions\UnblockUser;
use App\Auth\Actions\UpdateRealmUser;
use App\Auth\Data\CreateUserData;
use App\Auth\Data\UpdateUserData;
use App\Auth\Enums\UserAdminEvent;
use App\Auth\Http\Api\V1\Resources\UserData;
use App\Auth\Models\User;
use App\Realms\Models\Realm;
use App\Shared\Audit\Audit;
use App\Shared\Auth\Support\RequestUser;
use Bambamboole\Spectacular\QueryBuilder;
use Dedoc\Scramble\Attributes\IgnoreResponse;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Spatie\LaravelData\PaginatedDataCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class UserController
{
    public function __construct(
        private CreateRealmUser $createUser,
        private UpdateRealmUser $updateUser,
        private DeleteUser $deleteUser,
        private BlockUser $blockUser,
        private UnblockUser $unblockUser,
    ) {}

    /**
     * List the users of a realm
     *
     * @return PaginatedDataCollection<array-key, UserData>
     */
    public function index(Realm $realm): PaginatedDataCollection
    {
        $users = QueryBuilder::for($realm->users()->with(['realm', 'roles'])->getQuery())
            ->allowedFilters(
                AllowedFilter::partial('name'),
                AllowedFilter::partial('email'),
                AllowedFilter::callback('blocked', fn (Builder $query, mixed $value) => filter_var($value, FILTER_VALIDATE_BOOL)
                    ? $query->whereNotNull('blocked_at')
                    : $query->whereNull('blocked_at')),
                AllowedFilter::callback('verified', fn (Builder $query, mixed $value) => filter_var($value, FILTER_VALIDATE_BOOL)
                    ? $query->whereNotNull('email_verified_at')
                    : $query->whereNull('email_verified_at')),
            )
            ->allowedSorts('name', 'email', 'created_at')
            ->defaultSort('email')
            ->apiPaginate();

        return UserData::collect($users, PaginatedDataCollection::class);
    }

    /**
     * Show a user
     */
    public function show(Realm $realm, string $user): UserData
    {
        return UserData::fromUser($this->user($realm, $user));
    }

    /**
     * Create a user
     *
     * Without a password the user receives an invitation email with a link to choose one.
     */
    #[IgnoreResponse(200)]
    #[Response(201, type: UserData::class)]
    public function store(CreateUserData $data, Realm $realm): SymfonyResponse
    {
        $user = $this->createUser->fromData($realm, $data);

        return UserData::fromUser($user->refresh())->toResponse(request())->setStatusCode(SymfonyResponse::HTTP_CREATED);
    }

    /**
     * Update a user
     *
     * Fields left out retain their values.
     */
    public function update(UpdateUserData $data, Realm $realm, string $user): UserData
    {
        $user = $this->user($realm, $user);
        $this->updateUser->fromData($user, $data);

        return UserData::fromUser($user->refresh());
    }

    /**
     * Delete a user
     *
     * Their sessions end and their tokens are revoked. A person cannot delete themself.
     */
    public function destroy(Request $request, Realm $realm, string $user): SymfonyResponse
    {
        $user = $this->otherUser($request, $realm, $user);

        Audit::record(UserAdminEvent::UserDeleted, $user, context: [
            'name' => $user->name,
            'email' => $user->email,
            'realm' => $realm->slug,
        ]);

        $this->deleteUser->handle($user);

        return response()->noContent();
    }

    /**
     * Block a user
     *
     * A blocked user cannot sign in, and their sessions end. A person cannot block themself.
     */
    public function block(Request $request, Realm $realm, string $user): UserData
    {
        $user = $this->otherUser($request, $realm, $user);

        if (! $user->isBlocked()) {
            $this->blockUser->handle($user);
        }

        return UserData::fromUser($user->refresh());
    }

    /**
     * Unblock a user
     */
    public function unblock(Realm $realm, string $user): UserData
    {
        $user = $this->user($realm, $user);

        if ($user->isBlocked()) {
            $this->unblockUser->handle($user);
        }

        return UserData::fromUser($user->refresh());
    }

    /**
     * Send a password reset email
     *
     * Answers 429 while the realm still throttles reset links for the address.
     */
    #[IgnoreResponse(200)]
    #[Response(202, description: 'The email is on its way.')]
    public function sendPasswordReset(SendUserPasswordReset $send, Realm $realm, string $user): SymfonyResponse
    {
        $status = $send->handle($this->user($realm, $user));

        abort_if($status === PasswordBroker::RESET_THROTTLED, SymfonyResponse::HTTP_TOO_MANY_REQUESTS, 'A reset link was sent recently.');
        abort_unless($status === PasswordBroker::RESET_LINK_SENT, SymfonyResponse::HTTP_CONFLICT, 'The reset link could not be sent.');

        return response()->noContent(SymfonyResponse::HTTP_ACCEPTED);
    }

    /**
     * Resend the verification email
     *
     * Answers 409 when the address is already verified.
     */
    #[IgnoreResponse(200)]
    #[Response(202, description: 'The email is on its way.')]
    public function resendVerification(ResendUserVerification $resend, Realm $realm, string $user): SymfonyResponse
    {
        abort_unless($resend->handle($this->user($realm, $user)), SymfonyResponse::HTTP_CONFLICT, 'The email address is already verified.');

        return response()->noContent(SymfonyResponse::HTTP_ACCEPTED);
    }

    /**
     * Reset multi-factor authentication
     *
     * Removes the user's authenticator apps, passkeys and recovery codes.
     */
    public function resetMfa(ResetUserMfa $reset, Realm $realm, string $user): UserData
    {
        $user = $this->user($realm, $user);
        $reset->handle($user);
        Audit::record(UserAdminEvent::UserMfaReset, $user);

        return UserData::fromUser($user->refresh());
    }

    /**
     * End all sessions of a user
     *
     * Signs the user out everywhere and revokes the tokens issued to those sessions.
     */
    public function endSessions(EndUserSessions $end, Realm $realm, string $user): SymfonyResponse
    {
        $user = $this->user($realm, $user);
        $ended = $end->handle($user);
        Audit::record(UserAdminEvent::UserSessionsEnded, $user, context: ['count' => $ended]);

        return response()->noContent();
    }

    private function user(Realm $realm, string $user): User
    {
        return $realm->users()->whereKey($user)->firstOrFail();
    }

    private function otherUser(Request $request, Realm $realm, string $user): User
    {
        $user = $this->user($realm, $user);

        abort_if(RequestUser::of($request)?->is($user) === true, SymfonyResponse::HTTP_CONFLICT, 'A person cannot do this to themself.');

        return $user;
    }
}
