# Architecture decision records

Short records of the decisions that shape Releia: what the situation was, what was chosen and what it costs. Dates come from the git history. A record is not rewritten when the decision changes; a new record supersedes it.

| #                                                | Decision                                                      | Status   | Date       |
| ------------------------------------------------ | ------------------------------------------------------------- | -------- | ---------- |
| [0001](0001-nativephp-desktop-shell.md)          | Ship the Laravel app as a desktop app with NativePHP          | Accepted | 2026-10-14 |
| [0002](0002-local-first-sqlite-no-login.md)      | SQLite, local-first, no login, Tailscale as the boundary      | Accepted | 2026-10-14 |
| [0003](0003-i18n-portuguese-text-as-key.md)      | Translate with the Portuguese text as the key                 | Accepted | 2026-10-21 |
| [0004](0004-local-llm-with-confirmed-actions.md) | Run the assistant on a local model and confirm every change   | Accepted | 2026-12-15 |
| [0005](0005-metadata-provider-contract.md)       | Look up book metadata behind one contract, Open Library first | Accepted | 2026-10-14 |
| [0006](0006-web-demo-by-porting-presenters.md)   | Build the web demo by porting presenters and checking goldens | Accepted | 2026-11-26 |
| [0007](0007-searxng-for-optional-web-search.md)  | Web search through SearXNG behind an engine contract          | Accepted | 2026-12-21 |
| [0008](0008-explicit-agent-budgets.md)           | Give the agent explicit time and round budgets                | Accepted | 2026-12-15 |

## Format

Each record has a status, a date, the **Context** that forced a choice, the **Decision**, and the **Consequences**, good and bad.
