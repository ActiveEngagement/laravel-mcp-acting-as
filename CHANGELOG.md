# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-12-07

### Added

- The `mcp.acting-as` middleware. A request with a trusted caller's bearer token is logged in as the user its `X-Acting-As` email names, on the configured guard. Put it before the route's own auth middleware.
- A trusted caller that names no one, or an email no user has, gets a JSON-RPC error (`-32030` or `-32031`, HTTP 400). It is never served as the caller itself.
- Any other request has the `X-Acting-As` header removed before the app sees it, so a user's own token cannot name someone else.
- `config/mcp-acting-as.php`: the header name, the trusted callers and their tokens (`MCP_ACTING_AS_SAURON_TOKEN`), the guard and the user resolver.
- `ResolvesActingUsers` finds the user for an email. The default `UserProviderResolver` asks the guard's user provider. Bind your own to refuse deactivated users.
- `ActingUserResolved` and `ActingUserRefused` events. The caller and acting email are added to the log `Context` as `mcp.caller` and `mcp.acting_as`, and each refusal is logged as a warning.
- `AssertsActingAsContract::assertFollowsActingAsContract()` proves in an app's own test suite that its MCP route follows the contract.

[unreleased]: https://github.com/ActiveEngagement/laravel-mcp-acting-as/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/ActiveEngagement/laravel-mcp-acting-as/releases/tag/v0.1.0
