<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Resolvers;

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Config\Repository as Config;
use Override;

class UserProviderResolver implements ResolvesActingUsers
{
    public function __construct(protected Auth $auth, protected Config $config) {}

    /**
     * Finds the user by email through the guard's own user provider, as a login would.
     */
    #[Override]
    public function resolve(string $email, ?string $guard): ?Authenticatable
    {
        $guard ??= $this->config->string('auth.defaults.guard');
        $provider = $this->config->get(sprintf('auth.guards.%s.provider', $guard));

        return $this->auth->createUserProvider(is_string($provider) ? $provider : null)
            ?->retrieveByCredentials(['email' => $email]);
    }
}
