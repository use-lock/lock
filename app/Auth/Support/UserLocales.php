<?php
declare(strict_types=1);

namespace App\Auth\Support;

final class UserLocales
{
    /** @return list<string> */
    public static function all(): array
    {
        return array_values(array_map(strval(...), (array) config('lattice.i18n.locales', ['en'])));
    }
}
