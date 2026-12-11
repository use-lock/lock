<?php
declare(strict_types=1);

use App\Admin\Enums\ApiResource;
use App\Admin\Enums\ManagementScope;
use App\Admin\Http\Middleware\EnsureScopes;
use App\Auth\Http\Api\V1\Controllers\AccountController;
use App\Auth\Http\Api\V1\Controllers\UserController;
use App\Clients\Http\Api\V1\Controllers\ClientController;
use App\Realms\Http\Api\V1\Controllers\RealmController;
use App\Realms\Http\Api\V1\Controllers\RealmThemeAssetController;
use App\Realms\Http\Api\V1\Controllers\SocialProviderController;
use App\Resources\Http\Api\V1\Controllers\ResourceController;
use App\Roles\Http\Api\V1\Controllers\RoleController;
use App\Roles\Http\Api\V1\Controllers\UserRoleController;
use App\Shared\Auth\AccountScope;
use App\Tenants\Http\Api\V1\Controllers\TenantController;
use App\Tenants\Http\Api\V1\Controllers\TenantMemberController;
use App\Tenants\Http\Api\V1\Controllers\UserTenantController;
use Illuminate\Support\Facades\Route;
use Lock\Server\Realms\Http\Middleware\ResolveRealm;
use Lock\Server\Tokens\Http\Middleware\CheckAudience;
use Lock\Server\Tokens\Http\Middleware\CheckScopes;

/*
 * The management API is the master realm's protected resource, so it only
 * answers on the application host — RealmHostGate turns every other host away.
 * Authorization is scope only: a `client_credentials` token has no user behind
 * it, and nothing here reads one. When a person is behind the token,
 * EnsureScopes also intersects the required scopes with the ones their roles
 * still grant.
 */
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['auth:oidc', 'throttle:management-api'])
    ->group(function (): void {
        Route::middleware(CheckAudience::using(ApiResource::Admin))->group(function (): void {
            Route::middleware(EnsureScopes::using(ManagementScope::RealmsRead))->group(function (): void {
                Route::get('realms', [RealmController::class, 'index'])->name('realms.index');
                Route::get('realms/{realm}', [RealmController::class, 'show'])->name('realms.show');
                Route::get('realms/{realm}/theme-assets', [RealmThemeAssetController::class, 'index'])->name('realms.theme-assets.index');
                Route::get('realms/{realm}/theme-assets/{name}', [RealmThemeAssetController::class, 'show'])->name('realms.theme-assets.show');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::RealmsWrite))->group(function (): void {
                Route::post('realms', [RealmController::class, 'store'])->name('realms.store');
                Route::patch('realms/{realm}', [RealmController::class, 'update'])->name('realms.update');
                Route::delete('realms/{realm}', [RealmController::class, 'destroy'])->name('realms.destroy');
                Route::put('realms/{realm}/theme-assets/{name}', [RealmThemeAssetController::class, 'update'])->name('realms.theme-assets.update');
                Route::delete('realms/{realm}/theme-assets/{name}', [RealmThemeAssetController::class, 'destroy'])->name('realms.theme-assets.destroy');
            });
        });

        Route::middleware(CheckAudience::using(ApiResource::Management))->group(function (): void {
            Route::middleware(EnsureScopes::using(ManagementScope::SocialProvidersRead))->group(function (): void {
                Route::get('realms/{realm}/social-providers', [SocialProviderController::class, 'index'])->name('realms.social-providers.index');
                Route::get('realms/{realm}/social-providers/{social_provider}', [SocialProviderController::class, 'show'])->name('realms.social-providers.show');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::SocialProvidersWrite))->group(function (): void {
                Route::post('realms/{realm}/social-providers', [SocialProviderController::class, 'store'])->name('realms.social-providers.store');
                Route::patch('realms/{realm}/social-providers/{social_provider}', [SocialProviderController::class, 'update'])->name('realms.social-providers.update');
                Route::delete('realms/{realm}/social-providers/{social_provider}', [SocialProviderController::class, 'destroy'])->name('realms.social-providers.destroy');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::UsersRead))->group(function (): void {
                Route::get('realms/{realm}/users', [UserController::class, 'index'])->name('realms.users.index');
                Route::get('realms/{realm}/users/{user}', [UserController::class, 'show'])->name('realms.users.show');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::UsersWrite))->group(function (): void {
                Route::post('realms/{realm}/users', [UserController::class, 'store'])->name('realms.users.store');
                Route::patch('realms/{realm}/users/{user}', [UserController::class, 'update'])->name('realms.users.update');
                Route::delete('realms/{realm}/users/{user}', [UserController::class, 'destroy'])->name('realms.users.destroy');
                Route::post('realms/{realm}/users/{user}/block', [UserController::class, 'block'])->name('realms.users.block');
                Route::post('realms/{realm}/users/{user}/unblock', [UserController::class, 'unblock'])->name('realms.users.unblock');
                Route::post('realms/{realm}/users/{user}/password-reset', [UserController::class, 'sendPasswordReset'])->name('realms.users.password-reset');
                Route::post('realms/{realm}/users/{user}/verification', [UserController::class, 'resendVerification'])->name('realms.users.verification');
                Route::delete('realms/{realm}/users/{user}/mfa', [UserController::class, 'resetMfa'])->name('realms.users.mfa.destroy');
                Route::delete('realms/{realm}/users/{user}/sessions', [UserController::class, 'endSessions'])->name('realms.users.sessions.destroy');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::ClientsRead))->group(function (): void {
                Route::get('realms/{realm}/clients', [ClientController::class, 'index'])->name('realms.clients.index');
                Route::get('realms/{realm}/clients/{client}', [ClientController::class, 'show'])->name('realms.clients.show');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::ClientsWrite))->group(function (): void {
                Route::post('realms/{realm}/clients', [ClientController::class, 'store'])->name('realms.clients.store');
                Route::patch('realms/{realm}/clients/{client}', [ClientController::class, 'update'])->name('realms.clients.update');
                Route::delete('realms/{realm}/clients/{client}', [ClientController::class, 'destroy'])->name('realms.clients.destroy');
                Route::post('realms/{realm}/clients/{client}/secret', [ClientController::class, 'revealSecret'])->name('realms.clients.secret');
                Route::post('realms/{realm}/clients/{client}/rotate-secret', [ClientController::class, 'rotateSecret'])->name('realms.clients.rotate-secret');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::ResourcesRead))->group(function (): void {
                Route::get('realms/{realm}/resources', [ResourceController::class, 'index'])->name('realms.resources.index');
                Route::get('realms/{realm}/resources/{resource}', [ResourceController::class, 'show'])->name('realms.resources.show');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::ResourcesWrite))->group(function (): void {
                Route::post('realms/{realm}/resources', [ResourceController::class, 'store'])->name('realms.resources.store');
                Route::patch('realms/{realm}/resources/{resource}', [ResourceController::class, 'update'])->name('realms.resources.update');
                Route::delete('realms/{realm}/resources/{resource}', [ResourceController::class, 'destroy'])->name('realms.resources.destroy');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::RolesRead))->group(function (): void {
                Route::get('realms/{realm}/roles', [RoleController::class, 'index'])->name('realms.roles.index');
                Route::get('realms/{realm}/roles/{role}', [RoleController::class, 'show'])->name('realms.roles.show');
                Route::get('realms/{realm}/users/{user}/roles', [UserRoleController::class, 'index'])->name('realms.users.roles.index');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::RolesWrite))->group(function (): void {
                Route::post('realms/{realm}/roles', [RoleController::class, 'store'])->name('realms.roles.store');
                Route::patch('realms/{realm}/roles/{role}', [RoleController::class, 'update'])->name('realms.roles.update');
                Route::delete('realms/{realm}/roles/{role}', [RoleController::class, 'destroy'])->name('realms.roles.destroy');
                Route::put('realms/{realm}/users/{user}/roles', [UserRoleController::class, 'update'])->name('realms.users.roles.update');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::TenantsRead))->group(function (): void {
                Route::get('realms/{realm}/tenants', [TenantController::class, 'index'])->name('realms.tenants.index');
                Route::get('realms/{realm}/tenants/{tenant}', [TenantController::class, 'show'])->name('realms.tenants.show');
                Route::get('realms/{realm}/tenants/{tenant}/members', [TenantMemberController::class, 'index'])->name('realms.tenants.members.index');
                Route::get('realms/{realm}/tenants/{tenant}/members/{user}', [TenantMemberController::class, 'show'])->name('realms.tenants.members.show');
                Route::get('realms/{realm}/users/{user}/tenants', [UserTenantController::class, 'index'])->name('realms.users.tenants.index');
            });

            Route::middleware(EnsureScopes::using(ManagementScope::TenantsWrite))->group(function (): void {
                Route::post('realms/{realm}/tenants', [TenantController::class, 'store'])->name('realms.tenants.store');
                Route::patch('realms/{realm}/tenants/{tenant}', [TenantController::class, 'update'])->name('realms.tenants.update');
                Route::delete('realms/{realm}/tenants/{tenant}', [TenantController::class, 'destroy'])->name('realms.tenants.destroy');
                Route::put('realms/{realm}/tenants/{tenant}/members/{user}', [TenantMemberController::class, 'update'])->name('realms.tenants.members.update');
                Route::delete('realms/{realm}/tenants/{tenant}/members/{user}', [TenantMemberController::class, 'destroy'])->name('realms.tenants.members.destroy');
            });
        });
    });

/*
 * A person's own account, on every realm's host. The token only has to carry
 * the `account` scope: like userinfo, it answers whichever client the user
 * granted that scope to, and a token without a user behind it gets nothing.
 */
Route::prefix('v1')
    ->name('account.')
    ->middleware([ResolveRealm::class, 'auth:oidc', 'throttle:management-api', CheckScopes::using(AccountScope::NAME)])
    ->group(function (): void {
        Route::get('me', [AccountController::class, 'show'])->name('show');
        Route::patch('me', [AccountController::class, 'update'])->name('update');
    });
