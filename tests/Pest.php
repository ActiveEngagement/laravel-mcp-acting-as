<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * Calls the who-am-i tool on the protected MCP server with the given headers.
 *
 * @param  array<string, string>  $headers
 * @return TestResponse<Response>
 */
function callWhoAmI(array $headers, string $uri = '/mcp/who', int|string|array $id = 1): TestResponse
{
    return test()->postJson($uri, [
        'jsonrpc' => '2.0',
        'id' => $id,
        'method' => 'tools/call',
        'params' => ['name' => 'who-am-i-tool', 'arguments' => (object) []],
    ], $headers);
}

/**
 * @return array<string, string>
 */
function asSauron(?string $email = 'jane@actengage.com'): array
{
    return array_filter([
        'Authorization' => 'Bearer '.TestCase::SAURON_TOKEN,
        'X-Acting-As' => $email,
    ], is_string(...));
}
