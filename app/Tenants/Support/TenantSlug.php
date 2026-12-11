<?php
declare(strict_types=1);

namespace App\Tenants\Support;

/**
 * A tenant slug fills the `tenant:{tenant}` scope, so it stays a plain
 * lowercase word list that never needs escaping.
 */
final class TenantSlug
{
    public const string PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
}
