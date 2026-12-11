<?php
declare(strict_types=1);

namespace App\Roles\Data;

use App\Shared\Data\ApiData;
use Bambamboole\Spectacular\Attributes\SpecProperty;

final class SyncUserRolesData extends ApiData
{
    /** @param list<string>|null $roles */
    public function __construct(
        #[SpecProperty('UUIDs of the realm-wide roles the user holds afterwards. Roles left out are taken away; an empty list takes all of them away.')]
        public ?array $roles = null,
    ) {}

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return ['roles.*' => ['uuid']];
    }
}
