<?php
declare(strict_types=1);

namespace App\Tenants\Enums;

use App\Shared\Audit\Concerns\IsAdminEventType;
use App\Shared\Audit\Contracts\AdminEventType;

enum TenantAdminEvent: string implements AdminEventType
{
    use IsAdminEventType;

    case TenantCreated = 'tenant.created';
    case TenantUpdated = 'tenant.updated';
    case TenantDeleted = 'tenant.deleted';
    case MemberUpdated = 'tenant.member-updated';
    case MemberRemoved = 'tenant.member-removed';
}
