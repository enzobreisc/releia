# 0008. Give the agent explicit time and round budgets

- Status: Accepted
- Date: 2026-12-15 (`d63474b` adds `ChatTimeBudget` with the agent; `23566e0` and `2c187c5` refine how a turn ends)

## Context

A tool-calling loop on a small local model can run long or never settle: the model repeats a search, keeps asking for tools, or Ollama is slow to load the model. The built-in PHP server handles one request at a time, so a turn cannot run inside a request, and a job that is killed halfway leaves the page waiting. Early versions of a turn that used all its rounds ended with no answer and dropped what had been found.

## Decision

Make every limit explicit, named and nested, in [`ChatTimeBudget`](../../app/Services/Ai/Chat/ChatTimeBudget.php) and `ChatAgent`:

- At most five rounds per turn. The last round is sent without tools so the model must answer with what it has.
- No new round starts after 45 seconds. A model request has its own 60-second timeout, the slowest tool 15 seconds, so the worst case is 45 + 60 + 15 = 120 seconds.
- Each outer limit sits above the worst case of the one inside it: job timeout 130 s, queue worker timeout 140 s, queue `retry_after` 150 s. A turn that ends on time is never killed by its own job, and a running job is never handed to a second worker.
- A round that only repeats earlier calls ends the search, and the model is asked once more without tools.
- The tracker marks a turn older than 180 seconds as failed, and the job's `failed` handler deletes pending proposals and marks the turn as failed.
- Every end state is an `AgentOutcome` (answered, timed out, model unavailable, request failed, no answer) that the page can explain.

## Consequences

- A turn always ends, and always ends in a state the user can read. This is covered by tests (`ChatAgentTest`, `ChatTimeBudgetTest`).
- The numbers are tuned for one 4B model on one laptop. A slower machine hits the 45 seconds more often and gets a "time ran out" answer, and a bigger model may deserve a bigger budget. They are constants, not settings, so changing them is a code change.
- The nested limits are easy to break: raising the agent time without raising the job and worker timeouts brings the killed-halfway failure back. The comment in `ChatTimeBudget` and its test exist for that reason.
- Cutting the last round's tools means the model can answer without a fact it would have fetched. That was chosen over returning nothing.
