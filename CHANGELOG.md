# Changelog

All Zana packages share one version number and are released together. A release that did
not change this package is not listed.

## 2.43.0 — unreleased

### Added

- `make:crud`'s back office has a theme switch (System, Light, Dark) in its header, as the UI/UX standard now
  asks of every application with a dark theme. It writes `public/assets/theme.js`, which applies a saved choice in
  `<head>` before the stylesheets, and `public/assets/theme-switch.js`, which runs the menu, when the application has
  none; an application's own are kept. Hidden without JavaScript; no inline script.

## 2.42.0 — 2026-12-13

### Added

- `AGENTS.md` has a "User interface" section (FE-88, ADR-037), in every application: it points agents to the
  Zana UI/UX standard of the installed version (`standards/ui-ux.md` in the documentation), and asks them to reuse the
  application's tokens and components, give every view its states, check narrow and wide screens, the keyboard and
  contrast, and keep the Content-Security-Policy whole. Run `make:agents --force` after upgrading to get it.
- `make:crud` writes `public/assets/tokens.css` (the standard's design tokens, light and dark, WCAG 2.2 AA) and
  `public/assets/admin.css` when the application has none.

### Changed

- The back office `make:crud` writes links those stylesheets, has a header with a skip link, an empty state for an
  empty list, its messages announced (`role="status"`) and its errors tied to their fields (`aria-invalid`,
  `aria-describedby`). Back offices written before keep their layout: `make:crud` writes it only when missing.

## 2.38.0 — 2026-11-27

### Changed

- `make:repository`, `make:crud` and `make:plan` write Doctrine migration classes (FE-84, ADR-035), as
  `make:migration` does since 2.37: `VersionYYYYMMDDHHMMSS.php` in the module's `Infrastructure/Persistence/Migrations`,
  non-transactional on MySQL and MariaDB, with the same tables as before.
  - A second run finds its migration by its description (`create_<table>_table`), as a Zana file written before is
    found by its name. Either keeps its path and its kind, also with `--force`, so no second migration is written for
    a table.
  - The migrations of one plan, made in the same second, take the next free seconds.
  - A `repository-migration` or `crud-migration` stub copied into the application's `stubs/` still gives a Zana
    migration file, and so does a database package older than 2.37, which has no Doctrine Migrations.

## 2.30.0 — 2026-11-21

### Changed

- `AGENTS.md` names the shared kernel (2.30): the module Contracts in `config/architecture.php` that every layer may
  use, for values only, and never to be widened to silence a finding.

## 2.25.1 — 2026-11-15

### Changed

- `AGENTS.md`: the PSR-18 client for CAPTCHA providers is bounded and never retries; a token is never logged.

## 2.25.0 — 2026-11-14

### Changed

- `AGENTS.md`: a form under attack by bots, or a purchase bots race for, gets `#[VerifyHuman]` with
  `BotVerificationMiddleware` and mj-zana/captcha (FE-64).

## 2.24.0 — 2026-11-14

### Changed

- `AGENTS.md`: a public form that sends a message to people gets a rate limit and spam rules (`#[SpamRules]`, FE-63),
  and answers a validation error with 422.

## 2.23.0 — 2026-11-14

### Changed

- `AGENTS.md`: after adding a route or changing its access, an agent runs `security:exposure`, which shows the
  changes and writes nothing, and names every change in its summary. It never runs `--update` or `--init` and never
  edits `security/exposure.json`: recording a change approves it, which is a person's decision (FE-68 layer 4).

## 2.22.0 — 2026-11-14

### Changed

- `AGENTS.md`: `tests/SecurityTest.php` attacks every route; a failure is fixed in the route, and a route is left out
  only with the real reason (FE-68).

## 2.21.0 — 2026-11-14

### Changed

- Generated routes say who may reach them (FE-68, ADR-033):
  - `make:page` and `make:controller --web` write `#[PublicRoute(reason: '…')]`;
  - `make:controller` and `make:feature --http` write `#[RequiresAuthentication]` with `AuthorizationMiddleware` on
    the route. `--public="reason"` (and `"public"` in a plan's feature) makes one public instead. Without
    mj-zana/security, they refuse and say to install it or pass `--public`; without `SecurityServiceProvider` in
    `src/Bootstrap.php`, a manual step says to add it;
  - the HTTP test of a protected action proves an anonymous request gets 401, and leaves the signed-in request,
    which depends on the application, as an incomplete test with the request in a comment;
  - the CRUD preview controller is public: the signed token in its link is the access.
- `AGENTS.md`: every route says who may reach it, `#[PublicRoute]` is never added only to silence `check`, and an
  application's own sign-in middleware is declared in `security.access_middleware`.

## 2.20.0 — 2026-11-14

### Changed

- `AGENTS.md` tells agents to print users' URLs with `safe_url()`, to pass `FormInput::only()` to `insert()`
  and `update()`, and to send a sort, a field list or a search from the request through `orderByAllowed()`,
  `selectAllowed()` or `whereLike()`.

## 2.19.2 — 2026-11-07

### Security

- `AGENTS.md` says that templates do not escape objects, that a URL from users needs its scheme checked, and how
  to store uploads.

## 2.19.0 — 2026-11-07

### Changed

- `make:agents`: `AGENTS.md` asks agents for a security check on risky changes, and to report it in their
  summary (FE-67).

## 2.11.0 — 2026-11-01

### Added

- `make:plan <file.json>`: a module, its entities, value objects, repositories and features from one
  plan file (`zana.plan/1`), generated by the same `make:` commands in a temporary copy first, so
  nothing is written unless every step succeeds (FE-51, ADR-026).
- `agents.instructions` in `check`: a warning when `AGENTS.md` is missing or names another Zana version
  (FE-52).

### Changed

- `make:agents` writes the commands with the console script it was run with (FE-54), and `AGENTS.md`
  names `make:plan`.
- Requires `mj-zana/core` ^2.11.

## 2.8.0 — 2026-11-01

### Added

- Whole use cases (FE-47):
  - `make:feature … --field=name:type` gives the command or query typed properties (`string`, `int`,
    `float`, `bool`; `?type` optional); a required string gets `#[NotBlank]`;
  - `make:feature … --http` adds the vertical slice: an API action routed to
    `POST /api/<module>/<feature>` (`GET` for a query), the module's `ApiInput` (JSON or query string →
    a validated command or query; 400 or 422 with the field errors), and an HTTP test;
  - `make:value-object <Module> <Name> [--type=string|int|float]`: a value object with an example rule,
    and its test;
  - `make:repository <Module> <Entity>`: the database implementation of the entity's repository
    interface, with optimistic versions, its migration and its registration.
- `--format=json` on every `make:` command: the files, the wiring lines and the manual steps
  (`zana.make/1`).
- Manual steps name the providers missing from `src/Bootstrap.php`, and the commands name the packages
  the generated code needs.
- `AGENTS.md` describes the new commands and plans with `--dry-run --format=json` (FE-49).

### Changed

- `make:entity` writes `restore(<Entity>Id $id, int $version)`, used by the generated repository.
- The generated handler tests construct the command or query with example values for its fields.
- Generated files always have LF line endings, whatever line endings Git gave the stubs.
- The module stub's marker comments say that every `make:` command adds lines above them.

## 2.7.0 — 2026-10-31

### Added

- `make:agents [--zana-version] [--force]`: writes `AGENTS.md`, the rules and workflow of a Zana
  application for AI coding agents, linked to the documentation of the installed Zana version, with
  `CLAUDE.md` and `.github/copilot-instructions.md` pointing to it (FE-44).

### Changed

- Requires `mj-zana/core` and `mj-zana/console` ^2.7.

## 2.4.0 — 2026-10-26

### Changed

- Factory registrations declare the services they resolve with `uses()`, so the container checks
  their lifetimes at startup (FE-40).
- Requires `mj-zana/core` ^2.4.

## 2.3.0 — 2026-10-26

### Changed

- Tests and tooling (`tests/`, `phpunit.xml.dist`, `phpstan.neon.dist`) are no longer in Composer
  archives, so they stay out of production `vendor/` folders (FE-17).

## 2.2.0 — 2026-10-26

### Added

- `make:crud`: back-office screens for a content type, in one or every locale (`--translatable`):
  list, create, edit, publish, archive, delete after confirming, and a signed preview link
  (FE-32).
- `make:page`: a localised page with its routes, metadata and template (FE-16).
- `--web` on `make:module` and `make:controller`: HTML controllers and templates (FE-16).

## 2.0.0 — 2026-10-26

The final 2.0 release. No changes since 2.0.0-rc.1.

## 2.0.0-beta.3 — 2026-10-25

### Added

- Generated code is wired into the module class (`// zana:maker services` and `// zana:maker boot`
  markers); `Generator::manualSteps()` lists what could not be wired, and the commands print it.

## 2.0.0-alpha.3 — 2026-10-24

First release of the 2.0 line. Code generators that follow the Zana module layout. Conventions produce plain, explicit code you own, not runtime magic. Requires PHP 8.5 or later.

Documentation: [the maker guide](https://github.com/mjnable/zana-docs/blob/main/guides/maker.md).
