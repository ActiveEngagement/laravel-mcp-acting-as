# laravel-mcp-acting-as

`activeengagement/laravel-mcp-acting-as` lets a trusted caller (Sauron) act as one of an app's users on its Laravel MCP server, through the `X-Acting-As` header. It is a Laravel package, not an app: there is no `artisan`, no `.env` and no database. Linear ticket: SAU-6 (team Sauron).

## Foundational context

- php - ^8.4
- laravel/framework (illuminate/*) - ^12.0 | ^13.30
- laravel/mcp - ^1.3 (the servers it protects; dev only)
- orchestra/testbench - ^10 | ^11
- pestphp/pest - v4
- phpstan/phpstan with larastan/larastan - level max
- rector/rector with driftingly/rector-laravel
- laravel/pint

## The contract

This is the security boundary. Never weaken these rules:

- Honor `X-Acting-As` only for a request whose bearer token matches a configured caller (`hash_equals`). Remove the header from every other request.
- Log the acting user in on the configured guard, so the app's own policies apply. Never serve the request as the caller.
- Refuse a missing or unresolvable email with a JSON-RPC error and HTTP 400. 401 and 403 make MCP clients drop the message.
- Record both identities: log `Context`, events, and a warning on each refusal.

## Package design

- Laravel's first-party packages are the model. Read their source before you propose a design, and cite the file you followed.
- `config/mcp-acting-as.php` holds only `header`, `callers`, `guard` and `resolver`. Add an option only when it must exist. Prefer events and the `ResolvesActingUsers` contract for extension.
- When a contract exists, inject it in `__construct()`. When none exists, use the facade.
- Classes are never `final`. Use `protected`, not `private`, so that apps can extend the classes.

## Conventions

- Follow the structure, approach and naming of sibling files.
- Use descriptive names for variables and methods.
- Do not create verification scripts when a test can prove the behavior.
- Do not change dependencies without approval.
- Do not create documentation files unless asked. Keep the README short.
- When a public API, env var, error code or config key changes, also update `README.md`.
- Be concise in explanations.

## PHP

- Add `declare(strict_types=1);` to every PHP file.
- Always use curly braces for control structures.
- Use constructor property promotion. Do not leave an empty zero-parameter `__construct()`.
- Declare all parameter and return types. Use array shapes in PHPDoc.
- Comments are at most two lines. Use PHPDoc only for types and exceptions (`@param`, `@return`, `@var`, `@throws`). No other annotations.
- Overriding methods get `#[Override]`. PHPStan reports a missing one.

## Testing

- Tests are Pest feature tests with Orchestra Testbench, in `tests/Feature`. `tests/TestCase.php` registers a real `laravel/mcp` server (`/mcp/who`, with a `who-am-i-tool`) behind `mcp.acting-as` and `auth`, so tests prove what a tool actually sees.
- Use the helpers in `tests/Pest.php`: `callWhoAmI()` and `asSauron()`.
- Every change needs a new or updated test. Run the smallest set first: `vendor/bin/pest --compact tests/Feature/ActAsRequestedUserTest.php` or `--filter`.
- Do not delete tests without approval.

### Test doubles

- Fixtures and hand-written doubles live in `tests/Fixtures`. Doubles are named `Fake*` (for example `FakeActiveUserResolver`).
- Write a double. Do not use Mockery or `createMock()`. Laravel's fakes (`Event::fake()`, `Exceptions::fake()`) are fine.
- A double implements a contract. Do not double a concrete class.
- Double only external boundaries (the app's user lookup through `ResolvesActingUsers`). To prove the contract kit catches a broken server, extend the middleware in a fixture (`ActsWithoutRefusing`, `TrustsAnyCaller`).
- Test observable behavior: the MCP response, events, log context and logs. Do not assert private state or call private methods with reflection.

## Quality checks

After you change code, run:

```bash
composer qa
```

It fixes code style (Rector, Pint), then runs the tests, the style checks and PHPStan. The other scripts are `lint`, `test`, `test:unit`, `test:lint` and `test:types`.

CI runs `composer test:unit` on PHP 8.4 and 8.5 with Laravel 12 and 13, and on PHP 8.6 with Laravel 13. It runs `composer test:types` and `composer test:lint` on PHP 8.4.

## Committing

All commit messages and PR titles follow Conventional Commits: `<type>(<scope>): <description>`.

Types:

- `feat:` - new features
- `fix:` - bug fixes in package behavior (not CI, docs or infrastructure)
- `refactor:` - code refactoring
- `docs:` - documentation changes
- `style:` - code style or formatting, no logic changes
- `perf:` - performance improvements
- `test:` - test changes
- `chore:` - maintenance, releases, dependency updates, CI and infrastructure
- `security:` - security changes

Description style:

- Use lowercase after the colon.
- Use the imperative mood ("add feature", not "added feature").
- Keep it short but descriptive. The scope is a class or an area.
- Do not add Claude as a co-author.

Examples:

- `fix(ActAsRequestedUser): refuse an email with only spaces`
- `feat(Testing): check the guard in the contract kit`
- `chore: require illuminate/events`

## Pull requests

- Put the Linear ticket first in the title: `[SAU-XX] <type>(<scope>): <description>`. Without a ticket, use the conventional title alone.
- In the description, say why the change is needed and how to test it.
- Do not mention Claude in the description.
- Every change goes to `main` through a PR. A PR merges with rebase only, after the `Tests`, `Static Analysis` and `Changelog` checks pass.

## Changelog

`CHANGELOG.md` follows [Keep a Changelog 1.1.0](https://keepachangelog.com/en/1.1.0/). `composer test:lint` runs `bin/changelog check`, which rejects other formats.

- Add each notable change to `## [Unreleased]`, under `### Added`, `Changed`, `Deprecated`, `Removed`, `Fixed` or `Security`.
- Write entries for app developers. Do not copy commit messages. Leave out changes to tests, CI and internal code.
- A PR that does not change `CHANGELOG.md` fails the `Changelog` check. For changes to tests, CI or internal code, add the `skip-changelog` label.
- Do not add release headings or links by hand. `bin/changelog release` adds them.

## Releases

1. On a new branch, run `bin/changelog release patch` (or `minor` or `major`). It moves the `Unreleased` entries to the new version and prints the version. It stops if `Unreleased` has no entries.
2. Commit `CHANGELOG.md` as `chore: release vX.Y.Z` and open a PR.
3. When the PR merges, the `release` workflow tags the commit and creates the GitHub release with the entries.

Before 1.0.0, use `minor` for breaking changes. Composer's `^0.1` does not accept 0.2.
