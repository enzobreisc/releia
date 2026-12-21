# 0007. Web search through SearXNG behind an engine contract

- Status: Accepted
- Date: 2026-12-21 (`e0e5cf3` searches the web and answers outside the library)

## Context

The assistant refused every question that was not about the library with a fixed sentence, which is unhelpful for "who won this year's literary prize?" or a quick general question. Answering such questions needs fresh facts that a 4B model does not have. The app promises that the library stays on the machine, so any search must say what it sends and where, and it must be optional.

## Decision

- Add a `web_search` tool that depends on a `WebSearchEngine` interface (`search(string $query): array` of `WebSearchResult`, throwing `WebSearchUnavailable`).
- Implement it with [SearXNG](https://docs.searxng.org), a self-hosted metasearch engine, configured by `SEARXNG_URL` (default `http://localhost:8888`) and `SEARXNG_TIMEOUT` (8 seconds). It returns at most five results with titles, links and snippets limited to 300 characters.
- Change the system prompt: general questions are answered briefly, and recent facts, news and uncertain answers go through `web_search`, citing the source by title.
- Leave it off by default. Without an instance, the tool reports that it could not search and the assistant says so.

## Consequences

- No search API key, no vendor account and no tracking by the app. The only data that leaves is the question terms, sent to the user's own instance, which forwards them to the engines it is configured with.
- The user has to run SearXNG and enable its `json` format. This is more setup than a hosted API and is the price of the privacy claim.
- A different provider is one class that implements the contract, plus a binding in `AppServiceProvider`.
- Search results are untrusted text placed in the model's context. The prompt tells the model to answer only from the results and the app executes no instruction from them, but a small model can still be misled by a page; the answer shows that `web_search` was used.
- The prompt no longer refuses off-topic questions, so a 4B model may answer more of them badly. The evaluation cases follow the new policy to catch regressions.
