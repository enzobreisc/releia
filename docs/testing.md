# Testing and quality gates

Every gate below also runs in CI (`.github/workflows/tests.yml`), in the same order.

## Test layout

| Directory        | What it holds                                                                                                                                                       |
| ---------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `tests/Unit`     | Pure logic with no framework or database: value objects, formatters, matchers.                                                                                      |
| `tests/Feature`  | HTTP requests, actions, services, Inertia pages and migrations against an in-memory SQLite database. External APIs are faked and stray HTTP requests fail the test. |
| `tests/Arch`     | Architecture rules (see below).                                                                                                                                     |
| `tests/Fixtures` | Recorded API responses used by the fakes.                                                                                                                           |

Test names describe behavior, and new behavior or bug fixes come with a test.

## Running the gates

```bash
composer test            # Pint check, PHPStan, then the whole PHPUnit/Pest suite
composer arch            # only the architecture tests
composer lint            # fix formatting with Pint
npm run check            # lint and format check for the front end
npm run check:fix        # apply the front-end fixes
npm run types:check      # TypeScript, including missing English translation keys
npm run build            # production build; page tests need public/build
composer ci:check        # everything CI runs, in order
```

Run a single test with `php artisan test --filter="name of the test"`.

CI additionally measures line coverage with PCOV, prints the total in the job summary and uploads the HTML and Clover reports as the `coverage` artifact. Locally: `vendor/bin/pest --coverage` (needs PCOV or Xdebug).

CI also runs `composer audit` and `npm audit --audit-level=high` in a separate job that reports without blocking the merge.

## Architecture tests

`tests/Arch/ArchitectureTest.php` encodes the rules from `CLAUDE.md` with Pest's `arch()` so they fail the build instead of relying on review:

- No debugging calls (`dd`, `dump`, `ray`, `var_dump`, `var_export`, `print_r`) in the application.
- `env()` is only read inside `config/`.
- Models extend Eloquent's `Model`, enums are enums, form requests extend `FormRequest`, controllers extend the base controller.
- Controllers never use the `DB` facade; persistence lives in models, queries and services.
- Services, presenters and models never depend on controllers; the AI services and models never depend on the HTTP layer.
- The provider contracts (`MetadataProvider`, `WebSearchEngine`, `AuthorPhotoSource`, `ChatTool`) are interfaces, every `*Provider` in `BookLookup` implements `MetadataProvider`, and every `*Tool` in the chat tools implements `ChatTool`.

## Assistant evaluation

The assistant evaluation is not part of the automated suite. Unit and feature tests fake the model, so they are fast and deterministic. The evaluation sends real questions to a local Ollama model and scores the answers, so it needs Ollama running with the configured model and its results vary between runs:

```bash
php artisan releia:evaluate-assistant
```

## Known limitation: demo export

`bash demo/export/run.sh` (and therefore `npm run demo:test`) crashes with `zend_mm_heap corrupted` on some machines (PHP 8.4.1 on macOS), even on an untouched checkout. CI is not affected. Running it as `USE_ZEND_ALLOC=0 APP_NAME=releia bash demo/export/run.sh` avoids the crash; `APP_NAME` matters on a checkout without a `.env`, because the goldens record the app name. When a change touches page props, routes or presenters, mirror it in `demo/` and run `npm run demo:test` afterwards.
