<?php

declare(strict_types=1);

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use ActiveEngagement\McpActingAs\Events\ActingUserRefused;
use ActiveEngagement\McpActingAs\Events\ActingUserResolved;
use ActiveEngagement\McpActingAs\Refusal;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\FakeActiveUserResolver;
use Tests\Fixtures\User;

beforeEach(function (): void {
    $this->jane = User::forceCreate(['name' => 'Jane Doe', 'email' => 'jane@actengage.com', 'password' => 'secret']);
});

describe('a trusted caller', function (): void {
    it('acts as the person it names', function (): void {
        $response = callWhoAmI(asSauron('jane@actengage.com'));

        $response->assertOk()->assertJsonPath('result.content.0.text', 'jane@actengage.com');
    });

    it('acts as the person when the header has surrounding spaces', function (): void {
        $response = callWhoAmI(asSauron('  jane@actengage.com '));

        $response->assertJsonPath('result.content.0.text', 'jane@actengage.com');
    });

    it('announces who it acted as and for which caller', function (): void {
        Event::fake([ActingUserResolved::class]);

        callWhoAmI(asSauron());

        Event::assertDispatched(ActingUserResolved::class, fn (ActingUserResolved $event): bool => $event->caller === 'sauron'
            && $event->email === 'jane@actengage.com'
            && $event->user->is($this->jane));
    });

    it('puts both identities in the log context', function (): void {
        callWhoAmI(asSauron());

        expect(Context::get('mcp.caller'))->toBe('sauron')
            ->and(Context::get('mcp.acting_as'))->toBe('jane@actengage.com');
    });

    it('is recognized among several trusted callers', function (): void {
        config(['mcp-acting-as.callers' => ['sauron' => 'sauron-service-token', 'gandalf' => 'gandalf-token']]);
        Event::fake([ActingUserResolved::class]);

        $response = callWhoAmI(['Authorization' => 'Bearer gandalf-token', 'X-Acting-As' => 'jane@actengage.com']);

        $response->assertJsonPath('result.content.0.text', 'jane@actengage.com');
        Event::assertDispatched(ActingUserResolved::class, fn (ActingUserResolved $event): bool => $event->caller === 'gandalf');
    });

    it('logs the person in on the configured guard', function (): void {
        config(['mcp-acting-as.guard' => 'mcp']);

        callWhoAmI(asSauron());

        expect(auth()->guard('mcp')->user()?->is($this->jane))->toBeTrue()
            ->and(auth()->getDefaultDriver())->toBe('mcp');
    });

    it('reads the configured header', function (): void {
        config(['mcp-acting-as.header' => 'X-User-Email']);

        $response = callWhoAmI(['Authorization' => 'Bearer sauron-service-token', 'X-User-Email' => 'jane@actengage.com']);

        $response->assertJsonPath('result.content.0.text', 'jane@actengage.com');
    });
});

describe('refusals', function (): void {
    it('refuses a trusted caller that names nobody', function (?string $email): void {
        $response = callWhoAmI(asSauron($email), id: 7);

        $response->assertStatus(400)
            ->assertExactJson([
                'jsonrpc' => '2.0',
                'id' => 7,
                'error' => [
                    'code' => -32030,
                    'message' => 'A trusted caller must name the person it acts for in the [X-Acting-As] header.',
                    'data' => ['reason' => 'missing_acting_user'],
                ],
            ]);
    })->with([null, '', '   ']);

    it('refuses an email that belongs to nobody, instead of acting as the caller', function (): void {
        $response = callWhoAmI(asSauron('nobody@actengage.com'), id: 'abc');

        $response->assertStatus(400)
            ->assertJsonPath('id', 'abc')
            ->assertJsonPath('error.code', -32031)
            ->assertJsonPath('error.data.reason', 'unknown_acting_user')
            ->assertJsonMissingPath('result');
        expect(auth()->user())->toBeNull();
    });

    it('refuses a user the app resolver does not return, such as a deactivated one', function (): void {
        User::forceCreate(['name' => 'Gone', 'email' => 'gone@actengage.com', 'password' => 'secret']);
        app()->instance(ResolvesActingUsers::class, new FakeActiveUserResolver(['jane@actengage.com' => $this->jane]));

        $refused = callWhoAmI(asSauron('gone@actengage.com'));
        $allowed = callWhoAmI(asSauron('jane@actengage.com'));

        $refused->assertJsonPath('error.code', Refusal::UnknownActingUser->code());
        $allowed->assertJsonPath('result.content.0.text', 'jane@actengage.com');
    });

    it('answers an unreadable request id with a null id', function (): void {
        $response = callWhoAmI(asSauron('nobody@actengage.com'), id: ['not', 'an', 'id']);

        $response->assertJsonPath('id', null)->assertJsonPath('error.code', -32031);
    });

    it('announces and logs each refusal', function (): void {
        Event::fake([ActingUserRefused::class, MessageLogged::class]);

        callWhoAmI(asSauron('nobody@actengage.com'));

        Event::assertDispatched(ActingUserRefused::class, fn (ActingUserRefused $event): bool => $event->caller === 'sauron'
            && $event->email === 'nobody@actengage.com'
            && $event->refusal === Refusal::UnknownActingUser);
        Event::assertDispatched(MessageLogged::class, fn (MessageLogged $log): bool => $log->level === 'warning'
            && $log->context === ['mcp.caller' => 'sauron', 'mcp.acting_as' => 'nobody@actengage.com', 'reason' => 'unknown_acting_user']);
    });
});

describe('any other request', function (): void {
    it('cannot act for anyone without a trusted caller token', function (array $headers): void {
        Event::fake([ActingUserResolved::class]);

        $response = callWhoAmI($headers);

        $response->assertUnauthorized();
        Event::assertNotDispatched(ActingUserResolved::class);
    })->with([
        'no token' => [['X-Acting-As' => 'jane@actengage.com']],
        'another token' => [['Authorization' => 'Bearer someone-elses-token', 'X-Acting-As' => 'jane@actengage.com']],
        'an empty token' => [['Authorization' => 'Bearer ', 'X-Acting-As' => 'jane@actengage.com']],
    ]);

    it('never lets the app read the header', function (): void {
        $response = test()->post('/echo', [], ['X-Acting-As' => 'jane@actengage.com']);

        $response->assertOk()->assertSeeText('none');
    });

    it('turns off a caller that has no token', function (): void {
        config(['mcp-acting-as.callers' => ['sauron' => null, 'blank' => '']]);
        Event::fake([ActingUserResolved::class]);

        $response = callWhoAmI(['Authorization' => 'Bearer ', 'X-Acting-As' => 'jane@actengage.com']);

        $response->assertUnauthorized();
        Event::assertNotDispatched(ActingUserResolved::class);
    });

    it('keeps the user a request authenticated as itself', function (): void {
        $response = test()->actingAs($this->jane)->post('/echo', [], ['X-Acting-As' => 'someone@actengage.com']);

        $response->assertOk()->assertSeeText('none');
        expect(auth()->user()?->is($this->jane))->toBeTrue();
    });
});
