<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs\Http\Middleware;

use ActiveEngagement\McpActingAs\Contracts\ResolvesActingUsers;
use ActiveEngagement\McpActingAs\Events\ActingUserRefused;
use ActiveEngagement\McpActingAs\Events\ActingUserResolved;
use ActiveEngagement\McpActingAs\Refusal;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Log\Context\Repository as Context;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

class ActAsRequestedUser
{
    public const string ALIAS = 'mcp.acting-as';

    public function __construct(
        protected Config $config,
        protected Auth $auth,
        protected ResolvesActingUsers $users,
        protected Dispatcher $events,
        protected Context $context,
        protected LoggerInterface $logger,
    ) {}

    /**
     * Put this before the route's own auth middleware, so a trusted caller is already logged in as the person.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = $this->header();
        $caller = $this->caller($request);

        if ($caller === null) {
            $request->headers->remove($header);

            return $next($request);
        }

        $email = mb_trim((string) $request->headers->get($header, ''));

        if ($email === '') {
            return $this->refuse($request, $caller, null, Refusal::MissingActingUser);
        }

        $guard = $this->guard();
        $user = $this->users->resolve($email, $guard);

        if (! $user instanceof Authenticatable) {
            return $this->refuse($request, $caller, $email, Refusal::UnknownActingUser);
        }

        $this->actAs($user, $guard);
        $this->context->add(['mcp.caller' => $caller, 'mcp.acting_as' => $email]);
        $this->events->dispatch(new ActingUserResolved($caller, $email, $user));

        return $next($request);
    }

    /**
     * The name of the trusted caller whose bearer token the request carries, if any.
     */
    protected function caller(Request $request): ?string
    {
        $token = $request->bearerToken();

        if ($token === null || $token === '') {
            return null;
        }

        foreach ($this->callers() as $name => $expected) {
            if (hash_equals($expected, $token)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    protected function callers(): array
    {
        return array_filter(
            $this->config->array('mcp-acting-as.callers'),
            static fn (mixed $token, int|string $name): bool => is_string($name) && is_string($token) && $token !== '',
            ARRAY_FILTER_USE_BOTH,
        );
    }

    protected function actAs(Authenticatable $user, ?string $guard): void
    {
        $this->auth->guard($guard)->setUser($user);

        if ($guard !== null) {
            $this->auth->shouldUse($guard);
        }
    }

    protected function refuse(Request $request, string $caller, ?string $email, Refusal $refusal): JsonResponse
    {
        $this->logger->warning('MCP acting-as request refused.', [
            'mcp.caller' => $caller,
            'mcp.acting_as' => $email,
            'reason' => $refusal->value,
        ]);

        $this->events->dispatch(new ActingUserRefused($caller, $email, $refusal));

        $id = $request->json('id');

        return new JsonResponse([
            'jsonrpc' => '2.0',
            'id' => is_int($id) || is_string($id) ? $id : null,
            'error' => [
                'code' => $refusal->code(),
                'message' => $refusal->message($this->header()),
                'data' => ['reason' => $refusal->value],
            ],
        ], 400);
    }

    protected function header(): string
    {
        return $this->config->string('mcp-acting-as.header');
    }

    protected function guard(): ?string
    {
        $guard = $this->config->get('mcp-acting-as.guard');

        return is_string($guard) && $guard !== '' ? $guard : null;
    }
}
