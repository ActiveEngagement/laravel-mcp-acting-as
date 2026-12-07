<?php

declare(strict_types=1);

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use ActiveEngagement\McpActingAs\Http\Middleware\ActAsRequestedUser;
use ActiveEngagement\McpActingAs\McpActingAsServiceProvider;
use ActiveEngagement\McpActingAs\Resolvers\UserProviderResolver;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Tests\Fixtures\FakeActiveUserResolver;

it('registers the middleware alias', function (): void {
    $middleware = resolve(Router::class)->getMiddleware();

    expect($middleware)->toHaveKey('mcp.acting-as', ActAsRequestedUser::class);
});

it('defaults to the X-Acting-As header and the user provider resolver', function (): void {
    expect(config('mcp-acting-as.header'))->toBe('X-Acting-As')
        ->and(resolve(ResolvesActingUsers::class))->toBeInstanceOf(UserProviderResolver::class);
});

it('builds the resolver the config names', function (): void {
    config(['mcp-acting-as.resolver' => FakeActiveUserResolver::class]);
    app()->forgetInstance(ResolvesActingUsers::class);

    expect(resolve(ResolvesActingUsers::class))->toBeInstanceOf(FakeActiveUserResolver::class);
});

it('rejects a resolver that does not implement the contract', function (): void {
    config(['mcp-acting-as.resolver' => stdClass::class]);
    app()->forgetInstance(ResolvesActingUsers::class);

    expect(fn () => resolve(ResolvesActingUsers::class))
        ->toThrow(InvalidArgumentException::class, 'The [mcp-acting-as.resolver] class [stdClass] must implement');
});

it('publishes the config file', function (): void {
    $paths = ServiceProvider::pathsToPublish(McpActingAsServiceProvider::class, 'mcp-acting-as-config');

    expect($paths)->toHaveCount(1)
        ->and(array_values($paths)[0])->toEndWith('config/mcp-acting-as.php');
});
