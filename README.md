# Laravel MCP Acting-As

Lets a trusted caller, such as Sauron, act as one of your users on your Laravel MCP server.

Sauron calls every MCP server we own with one shared service token, plus an `X-Acting-As: <email>` header naming the person it is answering in Slack. That email is the person's user in each of our apps. This package makes your server honor the header safely:

- **Only a trusted caller may act for someone.** A request whose bearer token matches a configured caller is logged in as the user the email names, so your existing policies apply to that person.
- **Anyone else's header is removed** before your app sees it. A user's own token can never name someone else.
- **No fallback.** A missing or unknown email gets a JSON-RPC error. The request is never served as the service account.
- **Both identities are recorded** in the log `Context` (`mcp.caller`, `mcp.acting_as`), in events, and as a warning on each refusal. With `activeengagement/laravel-telemetry`, spans also carry the acting user.

Requires PHP 8.4+, Laravel 12 or 13.30+, and `laravel/mcp`.

## Installation

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/ActiveEngagement/laravel-mcp-acting-as" }
]
```

```bash
composer require activeengagement/laravel-mcp-acting-as
```

Give each trusted caller its own long, random token, and share it only with that caller:

```ini
MCP_ACTING_AS_SAURON_TOKEN=
MCP_ACTING_AS_GUARD=          # the guard your MCP route authenticates with; empty means the default guard
```

Add the middleware to your MCP route, **before** your own auth middleware:

```php
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/alchemy', AlchemyServer::class)
    ->middleware(['mcp.acting-as', 'auth:sanctum']);
```

Set `MCP_ACTING_AS_GUARD` to the guard in your auth middleware (`sanctum` above), so it sees the acting user. Inside tools, `$request->user()` is that person.

## Refusals

| Case | JSON-RPC code | `error.data.reason` |
| --- | --- | --- |
| A trusted caller sent no email | `-32030` | `missing_acting_user` |
| No user has the email | `-32031` | `unknown_acting_user` |

Both come with HTTP 400, as `laravel/mcp`'s own request errors do, so MCP clients show the message.

## Deactivated users and email case

The default resolver looks the email up through your guard's user provider, as a login would. To refuse deactivated users, or to match emails without regard to case, bind your own resolver:

```php
use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;

$this->app->bind(ResolvesActingUsers::class, ActiveUserResolver::class);
```

Return `null` from `resolve()` to refuse the request. Or publish the config and set `resolver`:

```bash
php artisan vendor:publish --tag=mcp-acting-as-config
```

## Testing your server

Prove your route follows the contract in your own suite:

```php
use ActiveEngagement\McpActingAs\Testing\AssertsActingAsContract;

uses(AssertsActingAsContract::class);

it('follows the acting-as contract', function (): void {
    $this->assertFollowsActingAsContract('/mcp/alchemy', User::factory()->create());
});
```

It sends five requests. It checks that the trusted caller acts as exactly that user, that unknown and missing emails are refused, and that the header is ignored without the caller's token. When `MCP_ACTING_AS_SAURON_TOKEN` is unset, it uses a test token.

## Development

```bash
composer qa          # fix code style, then run every check
composer test:unit   # Pest
composer test:lint   # Pint, Rector and the changelog format, without changes
composer test:types  # PHPStan
```
