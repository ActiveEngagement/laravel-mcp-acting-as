<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Override;

#[Description('Names the user the request is authenticated as.')]
class WhoAmITool extends Tool
{
    public function handle(Request $request): Response
    {
        $email = data_get($request->user(), 'email');

        return Response::text(is_string($email) ? $email : 'guest');
    }

    /**
     * @return array<string, never>
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
