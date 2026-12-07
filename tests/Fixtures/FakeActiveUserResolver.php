<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use Illuminate\Contracts\Auth\Authenticatable;
use Override;

/**
 * Knows only the users it is given, as an app resolver that skips deactivated users would.
 */
class FakeActiveUserResolver implements ResolvesActingUsers
{
    /**
     * @param  array<string, Authenticatable>  $activeUsers
     */
    public function __construct(protected array $activeUsers = []) {}

    #[Override]
    public function resolve(string $email, ?string $guard): ?Authenticatable
    {
        return $this->activeUsers[$email] ?? null;
    }
}
