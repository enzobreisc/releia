# Assistant context and continuing a turn

## Book context

- The book page has a "Perguntar ao assistente" action that opens `/assistant?book={id}`.
- The first message sent from that page starts a conversation with `chat_conversations.book_id` set (nullable, indexed, `ON DELETE SET NULL`, so deleting the book keeps the conversation).
- `ChatSystemPrompt::for()` adds one line naming the open book (title, authors, id) and saying that "este livro" and "ele" refer to it. The rest of the prompt still sends every fact to the tools, and writes still go through confirmed proposals.
- Only conversations with a `book_id` get that line; the context is read from the conversation on every round of a turn.
- A "Sobre: <title>" chip shows in the start page and the conversation header. Removing it on a conversation clears `book_id` (`DELETE /assistant/{conversation}/book`).
- `EvaluationCase::$openBookTitle` runs an evaluation question as if its conversation was opened from that book.

## Continuing a turn

A turn that ends as `timed_out` or `no_answer` keeps the tool results it already stored. The failure notice then offers "Continuar de onde parou", which sends a fixed message (`CONTINUE_MESSAGE`, translated through `lang/en.json`) with the regular send flow, so the model resumes with that context.
