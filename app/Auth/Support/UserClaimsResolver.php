<?php

declare(strict_types=1);

namespace App\Auth\Support;

use App\Auth\Models\User;
use App\Shared\Auth\AccountScope;
use Lock\Server\Shared\Scopes\ClaimSet;
use Lock\Server\Shared\Scopes\ClaimsAudience;
use Lock\Server\Shared\Scopes\ClaimsRequest;
use Lock\Server\Shared\Scopes\ClaimsResolver;

/**
 * The realm roles ride along as a flat `roles` list without a scope of their
 * own: they are part of the identity, so every audience sees them. The
 * properties are free-form and may be large, so only userinfo releases them.
 */
final class UserClaimsResolver implements ClaimsResolver
{
    /** @return array<string, mixed> */
    public function resolve(ClaimsRequest $request): array
    {
        $user = $request->user;

        if (! $user instanceof User) {
            return [];
        }

        $claims = [
            ...$this->scopedClaims($user, $request),
            RolesTokenClaim::CLAIM => $user->roleNames(),
        ];

        if ($request->audience === ClaimsAudience::Userinfo && in_array(AccountScope::NAME, $request->scopes, true)) {
            $claims['properties'] = (object) ($user->properties ?? []);
        }

        return $claims;
    }

    /** @return array<string, mixed> */
    private function scopedClaims(User $user, ClaimsRequest $request): array
    {
        return new ClaimSet([
            'profile' => [
                'name' => $user->name,
                'locale' => $user->locale,
                'zoneinfo' => $user->timezone,
                'updated_at' => $user->updated_at?->getTimestamp(),
            ],
            'email' => [
                'email' => $user->email,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
        ])->forScopes($request->scopes);
    }
}
