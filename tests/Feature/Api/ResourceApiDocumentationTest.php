<?php

declare(strict_types=1);

use App\Admin\Enums\ManagementScope;
use Bambamboole\Spectacular\OpenApi\GroupedOpenApiDocuments;
use Dedoc\Scramble\Generator;

const ACCOUNT_API_PATHS = ['/v1/me'];
const ADMIN_API_PATHS = ['/v1/realms', '/v1/realms/{realm}', '/v1/realms/{realm}/theme-assets', '/v1/realms/{realm}/theme-assets/{name}'];

it('documents resource operations and nested scope commands for the playground', function () {
    $document = app(Generator::class)();

    $collection = '/v1/realms/{realm}/resources';
    $item = $collection.'/{resource}';

    foreach ($document['paths'] as $path => $operations) {
        if (! str_starts_with($path, '/v1/') || in_array($path, ACCOUNT_API_PATHS, true)) {
            continue;
        }

        $category = in_array($path, ADMIN_API_PATHS, true) ? 'Admin API' : 'Management API';

        foreach ($operations as $method => $operation) {
            if (in_array($method, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                expect($operation['tags'])->toBe([$category]);
            }
        }
    }

    foreach ([$collection, $item] as $path) {
        expect($document['paths'][$path]['get']['security'] ?? null)
            ->toBe([['oauth2' => [ManagementScope::ResourcesRead->value]]]);
    }

    foreach (['post' => $collection, 'patch' => $item, 'delete' => $item] as $method => $path) {
        expect($document['paths'][$path][$method]['security'] ?? null)
            ->toBe([['oauth2' => [ManagementScope::ResourcesWrite->value]]]);
    }

    expect($document['paths'][$collection]['post']['responses'] ?? [])
        ->toHaveKey('201')->not->toHaveKey('200');

    foreach (['CreateResourceData', 'CreateResourceScopeData', 'UpdateResourceData', 'ResourceScopeChangeData'] as $name) {
        expect($document['components']['schemas'][$name]['properties'] ?? [])->not->toBeEmpty();
    }

    expect($document['components']['schemas']['UpdateResourceData']['required'] ?? [])
        ->toBeEmpty()
        ->and($document['paths'])->not->toHaveKey('/v1/realms/{realm}/resources/{resource}/scopes')
        ->and($document['components']['schemas']['ResourceScopeChangeData']['properties'])->toHaveKeys(['value', 'description', 'delete'])->not->toHaveKey('id')
        ->and($document['components']['schemas']['ResourceScopeData']['properties'])->not->toHaveKey('id')
        ->and($document['components']['schemas']['ResourceData']['properties'])->toHaveKey('scopes')
        ->and($document['components']['schemas']['UpdateResourceData']['properties']['scopes']['items']['$ref'])->toBe('#/components/schemas/ResourceScopeChangeData');
});

it('separates admin management and auth documentation', function () {
    $document = app(Generator::class)();
    $groups = GroupedOpenApiDocuments::create($document);

    expect($groups)->toHaveKeys(['admin', 'auth', 'management'])->toHaveCount(3);

    foreach ($document['paths'] as $path => $operations) {
        foreach ($operations as $method => $operation) {
            if (! in_array($method, ['get', 'post', 'put', 'patch', 'delete', 'head', 'options', 'trace'], true)) {
                continue;
            }

            $group = str_starts_with($path, '/v1/') && ! in_array($path, ACCOUNT_API_PATHS, true)
                ? (in_array($path, ADMIN_API_PATHS, true) ? 'admin' : 'management')
                : 'auth';

            expect($operation['x-group'] ?? null)->toBe($group)
                ->and($groups[$group]['paths'][$path][$method] ?? null)->toBe($operation);
        }
    }

    expect($document['paths']['/v1/realms']['get']['security'])
        ->toBe([['adminOAuth2' => ['realms:read']]])
        ->and($groups['admin']['paths'])->toHaveKeys(ADMIN_API_PATHS)->toHaveCount(count(ADMIN_API_PATHS))
        ->and($groups['management']['paths'])->toHaveKeys(['/v1/realms/{realm}/clients', '/v1/realms/{realm}/resources', '/v1/realms/{realm}/social-providers'])
        ->not->toHaveKeys(['/v1/realms', '/oauth/token'])
        ->and($groups['auth']['paths'])->toHaveKeys(['/oauth/token', '/oauth/userinfo', '/.well-known/openid-configuration', ...ACCOUNT_API_PATHS])
        ->not->toHaveKeys(['/v1/realms', '/v1/realms/{realm}/clients'])
        ->and($document['components']['securitySchemes']['adminOAuth2']['flows']['clientCredentials']['scopes'])
        ->toHaveKeys(['realms:read', 'realms:write'])->toHaveCount(2)
        ->and($document['components']['securitySchemes']['oauth2']['flows']['clientCredentials']['scopes'])
        ->not->toHaveKeys(['realms:read', 'realms:write'])
        ->toHaveKeys(['clients:read', 'resources:read', 'social-providers:read']);
});
