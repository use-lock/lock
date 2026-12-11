<?php
declare(strict_types=1);

namespace App\Shared\Auth;

/**
 * Lets a token read and change its own user through `/api/v1/me`, and puts
 * the user's properties into the userinfo response.
 */
final class AccountScope
{
    public const string NAME = 'account';
}
