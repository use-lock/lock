<?php

declare(strict_types=1);

namespace Tests\Helpers;

use App\Realms\Models\Realm;

function tenancyRealm(bool $tenantOnRegistration = true): Realm
{
    $realm = Realm::factory()->create();
    $realm->writeSettings(['tenancy' => true, 'tenant_on_registration' => $tenantOnRegistration]);

    return $realm;
}
