<?php

declare(strict_types=1);

use Laravel\Mcp\Facades\Mcp;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Fixtures\ActsWithoutRefusing;
use Tests\Fixtures\TrustsAnyCaller;
use Tests\Fixtures\User;
use Tests\Fixtures\WhoAmIServer;

beforeEach(function (): void {
    $this->jane = User::forceCreate(['name' => 'Jane Doe', 'email' => 'jane@actengage.com', 'password' => 'secret']);
});

it('passes a server that follows the contract', function (): void {
    $this->assertFollowsActingAsContract('/mcp/who', $this->jane);

    expect(config('mcp-acting-as.callers.sauron'))->toBe('sauron-service-token');
});

it('makes up a caller token when the environment has none', function (): void {
    config(['mcp-acting-as.callers.sauron' => null]);

    $this->assertFollowsActingAsContract('/mcp/who', $this->jane);

    expect(config('mcp-acting-as.callers.sauron'))->toBe('acting-as-contract-sauron-token');
});

it('fails a server without the middleware', function (): void {
    expect(fn () => $this->assertFollowsActingAsContract('/mcp/unprotected', $this->jane))
        ->toThrow(AssertionFailedError::class, 'The route did not run the [mcp.acting-as] middleware for the [sauron] caller.');
});

it('fails a server that refuses the trusted caller', function (): void {
    expect(fn () => $this->assertFollowsActingAsContract('/mcp/who', new User(['email' => 'stranger@actengage.com'])))
        ->toThrow(AssertionFailedError::class, 'The [sauron] caller was refused acting as [stranger@actengage.com].');
});

it('fails a server that acts as someone else', function (): void {
    $sam = User::forceCreate(['name' => 'Sam', 'email' => 'sam@actengage.com', 'password' => 'secret']);
    $impostor = new User(['email' => 'jane@actengage.com']);
    $impostor->id = $sam->id + 100;

    expect(fn () => $this->assertFollowsActingAsContract('/mcp/who', $impostor))
        ->toThrow(AssertionFailedError::class, 'The route acted as a different user.');
});

it('fails a server that does not refuse an unknown email', function (): void {
    Mcp::web('/mcp/lenient', WhoAmIServer::class)->middleware([ActsWithoutRefusing::class, 'auth']);

    expect(fn () => $this->assertFollowsActingAsContract('/mcp/lenient', $this->jane))
        ->toThrow(AssertionFailedError::class, 'An unknown email was not refused.');
});

it('fails a server that trusts the header from any caller', function (): void {
    Mcp::web('/mcp/gullible', WhoAmIServer::class)->middleware([TrustsAnyCaller::class, 'auth']);

    expect(fn () => $this->assertFollowsActingAsContract('/mcp/gullible', $this->jane))
        ->toThrow(AssertionFailedError::class, 'The route acted for someone on a request without a trusted caller token.');
});

it('needs a user with an email', function (): void {
    expect(fn () => $this->assertFollowsActingAsContract('/mcp/who', new User))
        ->toThrow(AssertionFailedError::class, 'The acting user needs an email.');
});
