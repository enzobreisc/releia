# 0004. Run the assistant on a local model and confirm every change

- Status: Accepted
- Date: 2026-12-15 (`d63474b` adds the local chat model, agent loop and tools)
- Supersedes: the embeddings experiment of 2026-11-25, removed on 2026-11-27 (see [`docs/ai-suggestions-plan.md`](../ai-suggestions-plan.md), in Portuguese)

## Context

The library is private, and the app is meant to work without an account or a paid API. An earlier attempt used local embeddings to reorder suggestions; it added a table and a model for a small gain, and it was removed. A chat that can answer "what did I read in March?" or "which authors do I only have one book from?" is a different problem: it needs tools over the library, not a model that remembers the library.

Small local models make mistakes, and some tool calls change data.

## Decision

- Use [Ollama](https://ollama.com) with a small tool-calling model (`qwen3.5:4b` by default) behind the `ChatModel` interface. The app asks for `think: false` and streams the answer.
- Give the model tools and make it answer from their results. Sixteen tools are registered; fifteen only read.
- The one write tool, `propose_action`, never writes to the library. It stores a `ChatProposal` of one of eight kinds, the page shows it as a card, and the change is applied only when the user confirms. A proposal of a turn that did not answer is deleted.
- Keep a fixed set of questions (`php artisan releia:evaluate-assistant`) so a change of model, prompt or tool can be measured against the previous one.

## Consequences

- The data stays on the machine. What leaves it is listed in the README: search terms to Open Library, an ISBN to Estante Virtual, and question terms to the user's own SearXNG ([0007](0007-searxng-for-optional-web-search.md)).
- A wrong tool call cannot corrupt the library: the worst case of a bad proposal is a card the user discards.
- The user needs Ollama, about 4 GB of disk and about 6 GB of memory for the default model. Without Ollama the page says so and the rest of the app works.
- A 4B model still picks the wrong tool or the wrong argument sometimes. The prompt carries many rules to compensate, which is brittle and has to be re-measured on every model change. The answers show which tools were used so the user can check them.
- The evaluation needs a real model, so it is a manual command and not part of CI. The test suite fakes the model and tests the loop, the tools and the presenters.
- Confirmation costs a click for every change. This is intended.
- Tool descriptions and the system prompt are written in Portuguese ([0003](0003-i18n-portuguese-text-as-key.md)).
