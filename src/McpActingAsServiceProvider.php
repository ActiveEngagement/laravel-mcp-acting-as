<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs;

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use ActiveEngagement\McpActingAs\Http\Middleware\ActAsRequestedUser;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Override;

class McpActingAsServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mcp-acting-as.php', 'mcp-acting-as');

        $this->app->bindIf(ResolvesActingUsers::class, static function (Application $app): ResolvesActingUsers {
            $class = $app->make(Config::class)->string('mcp-acting-as.resolver');
            $resolver = $app->make($class);

            throw_unless($resolver instanceof ResolvesActingUsers, InvalidArgumentException::class, sprintf(
                'The [mcp-acting-as.resolver] class [%s] must implement [%s].', $class, ResolvesActingUsers::class,
            ));

            return $resolver;
        });
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware(ActAsRequestedUser::ALIAS, ActAsRequestedUser::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/mcp-acting-as.php' => $this->app->configPath('mcp-acting-as.php'),
            ], 'mcp-acting-as-config');
        }
    }
}
