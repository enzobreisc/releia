# Contributing

Releia is a personal project and a portfolio piece, but issues and pull requests are welcome. The standards below are the ones the project is held to; the full text is in [CLAUDE.md](CLAUDE.md).

## Setup

Requirements: PHP 8.4, Composer, Node 22 or newer.

```bash
composer setup                       # dependencies, .env, APP_KEY, migrations and the front-end build
composer dev                         # web server at http://localhost:8000
composer native:dev                  # or the native window (needs an interactive terminal)
php artisan db:seed --class=DemoSeeder   # optional: a sample library to explore
```

The assistant is optional. To work on it, install [Ollama](https://ollama.com) and pull the default model; web search also needs a SearXNG instance. Both are described in the [README](README.md#assistant).

## Quality gates

Everything below must pass before a pull request is ready. CI runs `composer ci:check`, which is `npm run check`, `npm run types:check` and `composer test` (Pint in check mode, PHPStan and Pest).

```bash
vendor/bin/pint --dirty                       # format PHP (composer lint)
vendor/bin/phpstan analyse --memory-limit=1G  # static analysis, level 7 (composer types:check)
npm run check                                 # lint and format the front end and Markdown (npm run check:fix to fix)
npm run types:check                           # TypeScript type check, including missing translation keys
php artisan test                              # Pest suite
```

`composer test` runs Pint in check mode, PHPStan and Pest together.

## Code standards

- Code, identifiers, file names, routes, commits, PR descriptions and comments are in **English**. Only user-facing copy is in Brazilian Portuguese.
- No comment that restates the code. A short comment is welcome when it explains _why_ something non-obvious is done. Delete stale or commented-out code when you touch a file.
- Small functions, intention-revealing names, early returns, no magic numbers, strict types and no `any` in TypeScript.
- Controllers are thin: validation in Form Requests, rules in services, persistence in models. Presenters shape page props.
- Tests accompany new behavior and bug fixes, and their names describe behavior.

## Internationalization

The key of a translation is the Portuguese text: `__('Quero ler')` in PHP, `t('Quero ler')` from `useTranslation()` in React. Every new user-facing string needs an entry in [`lang/en.json`](lang/en.json), with `:name` placeholders on both sides. `npm run types:check` fails on a missing React key and `tests/Feature/LocaleTest.php` fails on a missing PHP key. Dates, ordinals and money go through `useTranslation()` or `DateLabel`, `Ordinal` and `Money`. See [ADR 3](docs/adr/0003-i18n-portuguese-text-as-key.md).

## The demo mirror

The [web demo](demo/README.md) reimplements the backend in TypeScript, so a change to page props, routes or presenters must be mirrored in `demo/` (presenters in `demo/src/presenters`). Then:

```bash
bash demo/export/run.sh    # renders the real pages into demo/golden (not committed)
npm run demo:test          # compares the ported presenters with the golden pages and replays the scenarios
```

A test that fails after the export means the TypeScript port disagrees with the PHP app. Fix the port, not the golden. See [ADR 6](docs/adr/0006-web-demo-by-porting-presenters.md).

## Assistant evaluation

Changes to the system prompt, the tools or the model are measured with a fixed set of questions against the sample library:

```bash
php artisan releia:evaluate-assistant                       # all questions with the configured model
php artisan releia:evaluate-assistant --model=qwen3.5:4b    # another Ollama model
php artisan releia:evaluate-assistant --filter="some text"  # only questions containing this text
```

It needs Ollama running and takes a few minutes. Run it before and after the change and compare the tools used, the answers and the time. The test suite fakes the model, so it does not replace this.

## Commits and pull requests

[Conventional Commits](https://www.conventionalcommits.org): `type(scope): imperative English subject`, with `feat`, `fix`, `refactor`, `test`, `docs`, `style`, `build`, `chore`, `perf` or `ci`. The subject is at most 72 characters with no trailing period. The body, when needed, explains _why_.

One concern per commit: never mix a refactor with a feature. Never commit secrets, `.env` or generated artifacts. The pull request template carries the checklist.

## Changelog

User-visible changes go under **Unreleased** in [CHANGELOG.md](CHANGELOG.md), in the [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) groups.
