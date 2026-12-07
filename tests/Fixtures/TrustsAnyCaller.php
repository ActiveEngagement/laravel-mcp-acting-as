<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use ActiveEngagement\McpActingAs\Http\Middleware\ActAsRequestedUser;
use Illuminate\Http\Request;
use Override;

/**
 * A broken server: it trusts the header from any caller.
 */
class TrustsAnyCaller extends ActAsRequestedUser
{
    #[Override]
    protected function caller(Request $request): string
    {
        return 'sauron';
    }
}
