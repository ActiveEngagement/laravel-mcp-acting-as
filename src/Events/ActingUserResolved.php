<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Events;

use Illuminate\Contracts\Auth\Authenticatable;

class ActingUserResolved
{
    public function __construct(
        public readonly string $caller,
        public readonly string $email,
        public readonly Authenticatable $user,
    ) {}
}
