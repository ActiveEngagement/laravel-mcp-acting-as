<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Who Am I')]
#[Version('1.0.0')]
class WhoAmIServer extends Server
{
    protected array $tools = [
        WhoAmITool::class,
    ];
}
