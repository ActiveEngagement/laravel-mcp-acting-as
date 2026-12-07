<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Events;

use ActiveEngagement\McpActingAs\Refusal;

class ActingUserRefused
{
    public function __construct(
        public readonly string $caller,
        public readonly ?string $email,
        public readonly Refusal $refusal,
    ) {}
}
