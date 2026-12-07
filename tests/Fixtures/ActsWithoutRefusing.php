<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use ActiveEngagement\McpActingAs\Http\Middleware\ActAsRequestedUser;
use ActiveEngagement\McpActingAs\Refusal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Override;

/**
 * A broken server: it answers instead of refusing an unknown or missing email.
 */
class ActsWithoutRefusing extends ActAsRequestedUser
{
    #[Override]
    protected function refuse(Request $request, string $caller, ?string $email, Refusal $refusal): JsonResponse
    {
        return new JsonResponse(['jsonrpc' => '2.0', 'id' => $request->json('id'), 'result' => (object) []]);
    }
}
