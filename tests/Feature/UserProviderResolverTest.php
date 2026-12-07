<?php

declare(strict_types=1);

use ActiveEngagement\McpActingAs\Resolvers\UserProviderResolver;
use Tests\Fixtures\User;

beforeEach(function (): void {
    $this->jane = User::forceCreate(['name' => 'Jane Doe', 'email' => 'jane@actengage.com', 'password' => 'secret']);
});

it('finds the user by email through the default guard', function (): void {
    $user = resolve(UserProviderResolver::class)->resolve('jane@actengage.com', null);

    expect($user)->toBeInstanceOf(User::class)
        ->and($user?->is($this->jane))->toBeTrue();
});

it('finds the user through the given guard', function (): void {
    $user = resolve(UserProviderResolver::class)->resolve('jane@actengage.com', 'mcp');

    expect($user?->getAuthIdentifier())->toBe($this->jane->getAuthIdentifier());
});

it('finds nobody for an unknown email', function (): void {
    $user = resolve(UserProviderResolver::class)->resolve('nobody@actengage.com', null);

    expect($user)->toBeNull();
});

it('finds nobody through a guard without a user provider, so the request is refused', function (): void {
    config(['auth.guards.custom' => ['driver' => 'session'], 'auth.defaults.provider' => null]);

    $user = resolve(UserProviderResolver::class)->resolve('jane@actengage.com', 'custom');

    expect($user)->toBeNull();
});
