## What and why

<!-- What changes, and why. Link the issue if there is one. -->

## Checklist

- [ ] `vendor/bin/pint --dirty` leaves nothing to format
- [ ] `vendor/bin/phpstan analyse --memory-limit=1G` passes
- [ ] `npm run check` and `npm run types:check` pass
- [ ] `php artisan test` passes, and new behavior and bug fixes have tests with behavior-describing names
- [ ] New user-facing strings are in `lang/en.json`
- [ ] No unnecessary comments, dead code or unused imports remain in the files I touched
- [ ] Page props, routes or presenters changed: mirrored in `demo/`, and `bash demo/export/run.sh` then `npm run demo:test` pass
- [ ] Commits follow Conventional Commits, one concern each
- [ ] `CHANGELOG.md` has an entry under Unreleased if the change is visible to users
