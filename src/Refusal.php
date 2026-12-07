<?php

declare(strict_types=1);

namespace ActiveEngagement\McpActingAs;

enum Refusal: string
{
    case MissingActingUser = 'missing_acting_user';
    case UnknownActingUser = 'unknown_acting_user';

    /**
     * Implementation-defined JSON-RPC server errors. laravel/mcp uses -32020 to -32022.
     */
    public function code(): int
    {
        return match ($this) {
            self::MissingActingUser => -32030,
            self::UnknownActingUser => -32031,
        };
    }

    public function message(string $header): string
    {
        return match ($this) {
            self::MissingActingUser => sprintf('A trusted caller must name the person it acts for in the [%s] header.', $header),
            self::UnknownActingUser => sprintf('No active user has the email in the [%s] header.', $header),
        };
    }
}
