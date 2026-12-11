<?php
declare(strict_types=1);

namespace App\Shared\Tenants;

use Lock\Server\Shared\Scopes\Scope;

/**
 * The scope that names the one tenant a token acts in, filled with the
 * tenant's slug, such as `tenant:acme`.
 */
final class TenantScope
{
    public const string TEMPLATE = 'tenant:{tenant}';

    public static function names(Scope $scope): bool
    {
        return $scope->template === self::TEMPLATE;
    }
}
