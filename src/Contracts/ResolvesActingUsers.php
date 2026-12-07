<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface ResolvesActingUsers
{
    /**
     * Find the user a trusted caller acts for, or null to refuse the request.
     */
    public function resolve(string $email, ?string $guard): ?Authenticatable;
}
