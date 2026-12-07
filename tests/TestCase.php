<?php

declare(strict_types=1);

namespace Tests;

use ActiveEngagement\McpActingAs\McpActingAsServiceProvider;
use ActiveEngagement\McpActingAs\Testing\AssertsActingAsContract;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\McpServiceProvider;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Override;
use Tests\Fixtures\User;
use Tests\Fixtures\WhoAmIServer;

#[WithMigration]
abstract class TestCase extends OrchestraTestCase
{
    use AssertsActingAsContract;
    use RefreshDatabase;

    public const string SAURON_TOKEN = 'sauron-service-token';

    #[Override]
    protected function getPackageProviders($app): array
    {
        return [
            McpServiceProvider::class,
            McpActingAsServiceProvider::class,
        ];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        $app->make(Repository::class)->set([
            'database.default' => 'testing',
            'auth.providers.users.model' => User::class,
            'auth.guards.mcp' => ['driver' => 'session', 'provider' => 'users'],
            'mcp-acting-as.callers.sauron' => self::SAURON_TOKEN,
        ]);
    }

    /**
     * `/mcp/who` is an MCP server behind the middleware and the app's own auth. `/echo` shows the header the app sees.
     */
    #[Override]
    protected function defineRoutes($router): void
    {
        Mcp::web('/mcp/who', WhoAmIServer::class)->middleware(['mcp.acting-as', 'auth']);
        Mcp::web('/mcp/unprotected', WhoAmIServer::class);

        /** @var Router $router */
        $router->post('/echo', static fn (Request $request): string => $request->header('X-Acting-As') ?? 'none')
            ->middleware('mcp.acting-as');
    }
}
