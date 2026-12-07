<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Testing;

use ActiveEngagement\McpActingAs\Events\ActingUserResolved;
use ActiveEngagement\McpActingAs\Refusal;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;

/**
 * Use in a Laravel TestCase to prove an MCP route follows the acting-as contract.
 */
trait AssertsActingAsContract
{
    /**
     * Sends five requests to the route and fails on the first broken rule.
     */
    protected function assertFollowsActingAsContract(
        string $uri,
        Authenticatable $user,
        string $caller = 'sauron',
        string $unknownEmail = 'nobody@acting-as.invalid',
    ): void {
        $email = data_get($user, 'email');
        Assert::assertIsString($email, 'The acting user needs an email.');

        $token = $this->actingAsCallerToken($caller);
        $header = Config::string('mcp-acting-as.header');

        /** @var list<ActingUserResolved> $resolved */
        $resolved = [];
        Event::listen(ActingUserResolved::class, function (ActingUserResolved $event) use (&$resolved): void {
            $resolved[] = $event;
        });

        $response = $this->sendActingAsProbe($uri, ['Authorization' => 'Bearer '.$token, $header => $email]);
        Assert::assertNull($this->actingAsRefusal($response), sprintf('The [%s] caller was refused acting as [%s].', $caller, $email));
        $actedAs = $resolved[0] ?? null;
        Assert::assertInstanceOf(ActingUserResolved::class, $actedAs, sprintf('The route did not run the [mcp.acting-as] middleware for the [%s] caller.', $caller));
        Assert::assertSame($user->getAuthIdentifier(), $actedAs->user->getAuthIdentifier(), 'The route acted as a different user.');

        $response = $this->sendActingAsProbe($uri, ['Authorization' => 'Bearer '.$token, $header => $unknownEmail]);
        Assert::assertSame(Refusal::UnknownActingUser->code(), $this->actingAsRefusal($response), 'An unknown email was not refused.');

        $response = $this->sendActingAsProbe($uri, ['Authorization' => 'Bearer '.$token]);
        Assert::assertSame(Refusal::MissingActingUser->code(), $this->actingAsRefusal($response), 'A trusted caller without the header was not refused.');

        $this->sendActingAsProbe($uri, [$header => $email]);
        $this->sendActingAsProbe($uri, ['Authorization' => 'Bearer not-'.$token, $header => $email]);
        Assert::assertCount(1, $resolved, 'The route acted for someone on a request without a trusted caller token.');
    }

    /**
     * The caller's configured token, or a test token when the environment has none.
     */
    protected function actingAsCallerToken(string $caller): string
    {
        $key = sprintf('mcp-acting-as.callers.%s', $caller);
        $token = Config::get($key);

        if (is_string($token) && $token !== '') {
            return $token;
        }

        Config::set($key, $token = sprintf('acting-as-contract-%s-token', $caller));

        return $token;
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    protected function sendActingAsProbe(string $uri, array $headers): TestResponse
    {
        return $this->postJson($uri, ['jsonrpc' => '2.0', 'id' => 'acting-as-contract', 'method' => 'ping'], $headers);
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    protected function actingAsRefusal(TestResponse $response): ?int
    {
        $code = $response->json('error.code');

        return in_array($code, array_map(static fn (Refusal $refusal): int => $refusal->code(), Refusal::cases()), true) ? $code : null;
    }
}
