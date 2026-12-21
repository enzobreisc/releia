# 0006. Build the web demo by porting presenters and checking goldens

- Status: Accepted
- Date: 2026-11-26 (`feat(demo)` commits and the Pages workflow)

## Context

A recruiter cannot install an unsigned Mac app, and a screenshot does not show how the app behaves. A hosted demo needs the UI to run without the Laravel backend, because there is no server to host a personal SQLite app for strangers. Rewriting the UI for the demo would let it drift from the real app.

## Decision

Run the real React pages in the browser and replace the backend with TypeScript:

- `demo/src` reimplements the controllers' behavior against a library kept in the browser's local storage, with the Laravel presenters ported one to one (`demo/src/presenters`).
- `bash demo/export/run.sh` seeds a throwaway SQLite database with the sample library and renders every page through the real PHP app as Inertia JSON, into `demo/golden` (pt-BR and en). The export is deterministic: fixed clock, seeded Faker, pinned Inertia version.
- `npm run demo:test` renders each page from the ported presenters and compares it with the golden page. A second suite replays recorded scenarios (add, read, shop, undo).
- CI exports, tests, builds and deploys the demo to GitHub Pages on every push to `main`. A pull request runs everything except the deploy.
- The definition of done requires mirroring any change to page props, routes or presenters in `demo/`.

## Consequences

- The demo shows what the app renders, and a drift between the PHP presenter and its port fails a test instead of going unnoticed.
- Every change to page props is written twice, in PHP and in TypeScript. This is the main cost, and it slows down changes to presenters.
- The goldens are generated and not committed, so a fresh clone must run the export before `demo:test` or `demo:build`. The export needs a working PHP 8.4 install with the Composer dependencies; CI is the reference run.
- Features that need the Mac (menu bar, Tailscale, Google Books, prices, spine scanning) are not in the demo. The assistant is mirrored with canned data, not a model.
- Showcase images and the GIF are rendered from the demo, so they always match the sample library.
