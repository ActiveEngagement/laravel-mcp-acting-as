<?php

declare(strict_types=1);

use ActiveEngagement\McpActingAs\Resolvers\UserProviderResolver;

return [

    /*
    |--------------------------------------------------------------------------
    | Acting-As Header
    |--------------------------------------------------------------------------
    |
    | The request header that names the person a trusted caller acts for. Its
    | value is that person's email, which is their user in each of our apps.
    |
    */

    'header' => env('MCP_ACTING_AS_HEADER', 'X-Acting-As'),

    /*
    |--------------------------------------------------------------------------
    | Trusted Callers
    |--------------------------------------------------------------------------
    |
    | Each trusted caller is a name and the bearer token it sends. Only these
    | callers may act for someone. From any other request, the header above
    | is removed before your app sees it. A caller without a token is off.
    |
    */

    'callers' => [
        'sauron' => env('MCP_ACTING_AS_SAURON_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guard
    |--------------------------------------------------------------------------
    |
    | The guard the acting user is logged in on, for the rest of the request.
    | Use the guard your MCP route authenticates with. Null means the app's
    | default guard. Its user provider also finds the user by their email.
    |
    */

    'guard' => env('MCP_ACTING_AS_GUARD'),

    /*
    |--------------------------------------------------------------------------
    | User Resolver
    |--------------------------------------------------------------------------
    |
    | Finds the user for an email. Bind your own ResolvesActingUsers class to
    | refuse deactivated users or to match emails without regard to case.
    |
    */

    'resolver' => UserProviderResolver::class,

];
