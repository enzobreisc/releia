# Portfolio notes

A candid list of what would make Releia stand out more to a reviewer, and how to present it. Items are ordered by value for the effort. Effort is S (hours), M (a day or two) or L (a week or more).

## How to present this project

### The 60-second pitch

Releia is a Mac app I use to track the physical books I read. It is a Laravel and React app packaged with NativePHP, with a local SQLite database and no account. The interesting parts are three. First, a local assistant: a small language model on my laptop that answers questions about my library through sixteen tools, and can only change data through proposals I confirm. Second, one quick-log page that runs in two places, the menu bar and my phone over Tailscale, against the same database. Third, a web demo that runs the real React pages in the browser, with the backend ported to TypeScript and checked against pages exported from the PHP app. The code follows a written standard, has more than a thousand tests, and the decisions are recorded as ADRs.

### Three things to show first

1. **The live demo** ([enzobreisc.github.io/releia](https://enzobreisc.github.io/releia/)): add a book, log a session, open the bookcase and the statistics. It needs nothing installed.
2. **The assistant turn**: ask a question, watch the tools run and the answer stream, then confirm a proposal. Then open [`ChatAgent`](../app/Services/Ai/Chat/ChatAgent.php) and [`ChatTimeBudget`](../app/Services/Ai/Chat/ChatTimeBudget.php) to show the limits ([ADR 8](adr/0008-explicit-agent-budgets.md)).
3. **The engineering trail**: the [architecture document](architecture.md), the [ADRs](adr/README.md) and the golden-page demo tests ([ADR 6](adr/0006-web-demo-by-porting-presenters.md)). This is what separates the project from a tutorial app.

### Honest limitations

Say these before a reviewer finds them.

- **Single user, no login.** The security model is "your Mac and your tailnet". It is a design choice for a personal app ([ADR 2](adr/0002-local-first-sqlite-no-login.md)), not a multi-user product.
- **Not notarized, Apple Silicon only.** The first launch needs **Open Anyway**.
- **A 4B model makes mistakes.** The assistant shows the tools it used, confirms every change and has a fixed evaluation, but the answers are not guaranteed.
- **Brazilian focus.** New-book search favors Portuguese editions with a Brazilian ISBN, and prices come from Estante Virtual, which has no API and can block requests.
- **The demo is a second implementation.** Page props are written twice, and the goldens are what keep the copy honest.
- **Tested by a mocked model.** The Pest suite fakes Ollama. The real-model check is a manual command.

## Status

| Item                                                                   | Status                      |
| ---------------------------------------------------------------------- | --------------------------- |
| Assistant web search (SearXNG)                                         | Shipped in this branch      |
| Barcode Shortcut flow on the phone quick log                           | Shipped in this branch      |
| Global search in the command palette                                   | Done in the polish branches |
| Assistant that knows the page you are on, and a "continue" action      | Done in the polish branches |
| First-run experience with an opt-in sample library                     | Done in the polish branches |
| `releia:mobile-setup` command                                          | Done in the polish branches |
| Architecture tests and stronger CI (coverage, audit, concurrency)      | Done in the polish branches |
| Refreshed and mobile screenshots                                       | Done in the polish branches |
| README, architecture document, ADRs, changelog, contributing, security | Done in the polish branches |
| Items 1 to 9 below                                                     | Open                        |

## What is still open

### 1. Publish assistant evaluation results

- **Why it matters:** "I built an agent" is common; "I measure it and here are the numbers per model" is rare. It turns a claim about quality into evidence.
- **Scope:** run `php artisan releia:evaluate-assistant` on two or three Ollama models, record pass rate per question, tools called and latency in `docs/assistant-evaluation.md` with the date, model and hardware. Link it from the README and from [ADR 4](adr/0004-local-llm-with-confirmed-actions.md).
- **Effort:** S. It needs a Mac with Ollama and a few hours of model time.
- **Status:** Open.

### 2. A short screencast

- **Why it matters:** most reviewers will not install the app, and the demo cannot show the menu bar window, the phone or the assistant on a real model.
- **Scope:** 60 to 90 seconds, no narration needed: global shortcut and quick log, a spine scan, one assistant turn with a proposal, the phone barcode flow. Host it as a GitHub release asset or on a video site, and embed the link at the top of the README.
- **Effort:** S.
- **Status:** Open.

### 3. A browser smoke test of the web demo in CI

- **Why it matters:** `demo:test` checks presenters and scenarios in Vitest, but nothing opens the built demo in a browser. A broken bundle or routing on GitHub Pages would ship unnoticed, and the screenshots are only taken by hand.
- **Scope:** a Playwright test that serves `dist-demo/`, opens the home page, adds a book, logs a session and opens the statistics, failing on console errors. Run it in the `pages` workflow before the deploy.
- **Effort:** S to M.
- **Status:** Open.

### 4. Accessibility pass with automated checks

- **Why it matters:** accessibility is a common review question and rarely done well in portfolio apps. The app has custom controls (bookcase drag and drop, the page slider, dialogs) where it matters.
- **Scope:** run axe against the main pages of the demo in the Playwright test from item 3; fix focus order, labels, contrast and keyboard access for the bookcase, dialogs and toasts; record what was checked and what is known to be missing.
- **Effort:** M.
- **Status:** Open.

### 5. Performance budget on a large library

- **Why it matters:** the sample library has a few dozen books. A reviewer who asks "what happens with 5,000?" deserves a number, and the Library page is the likely weak spot.
- **Scope:** a seeder for several thousand books and readings; a test that fails on query count growth per page (N+1) with `DB::listen`; measure Library, Statistics and Timeline response time and payload size; add pagination or virtualization where the numbers are bad; write the budget down.
- **Effort:** M.
- **Status:** Open.

### 6. Apple notarization and a release workflow

- **Why it matters:** a signed, notarized `.dmg` removes the Gatekeeper workaround, the first friction a user meets. A release built by CI from a tag shows a complete delivery pipeline.
- **Scope:** an Apple Developer account (paid, about 99 USD a year), a Developer ID certificate, notarization in the NativePHP build, and a GitHub Actions job on a macOS runner that builds and attaches the `.dmg` to the release.
- **Effort:** M, blocked until there is a paid account.
- **Status:** Open. Releases are built by hand today.

### 7. A case study

- **Why it matters:** it shows how you think, which the code alone does not. The material already exists in the ADRs.
- **Scope:** one 1,000 to 1,500 word post on the assistant: why tools and confirmations instead of free-form answers, the nested time budgets, what a 4B model gets wrong, how the evaluation caught regressions. Link it from the README.
- **Effort:** M.
- **Status:** Open.

### 8. Data export and backup

- **Why it matters:** the pitch is local-first and your own data. A product that says so should let you take the data out. It also covers the "what if the app stops working" question.
- **Scope:** export the library, readings, sessions and notes as JSON and CSV from Settings, and an import that round-trips the JSON; document where the SQLite file lives and how to back it up.
- **Effort:** M.
- **Status:** Open. No export exists today.

### 9. React component tests outside the demo

- **Why it matters:** the front end is tested through the demo's golden pages and scenarios, which check data and flows but not component behavior such as the page logger, the discard guard or the bookcase editing hooks.
- **Scope:** Testing Library tests for the hooks and components with the most logic (`use-page-logger`, `use-discard-guard`, `use-bookcase-editing`, the assistant composer), run in CI.
- **Effort:** M.
- **Status:** Open.

### Housekeeping

- `docs/ai-suggestions-plan.md` is a Portuguese planning document for an experiment that was later removed. Translate it with a note at the top, or move it under `docs/archive/`. `docs/scope.pdf` is an original scope document in the same folder; decide whether it belongs in a public repository.
- Label a few issues as `good first issue` and keep the open items above as a public roadmap, so the repository looks maintained.

## Not worth doing

- **Multi-user accounts or a hosted version.** It contradicts the local-first design and adds a security surface without making the engineering more interesting.
- **A cloud model option.** It would break the "your library stays on your Mac" claim that the assistant is built around.
- **More screens.** The app already has more than a reviewer will open. Depth in the items above is worth more.
