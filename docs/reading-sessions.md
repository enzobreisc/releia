# Reading sessions

A session records pages read in one sitting. The page range and the pages that count as read are stored separately, so the statistics do not depend on the reader moving a cursor honestly.

## What a session stores

| Column                   | Meaning                                                                                                                                           |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| `page_from`, `page_to`   | The range the session crossed, both ends included. A forward session starts on the page after `reading.current_page`.                             |
| `pages_read`             | What counts as read. The whole range unless the reader said part of it was skipped. Every statistic, the daily goal and the pace sum this column. |
| `is_reread`              | The range was already behind `reading.current_page`. A reread does not move the reading and does not change its status.                           |
| `minutes`                | Timed minutes, or the figure the reader corrected.                                                                                                |
| `started_at`, `ended_at` | Start and end of a timed session. `ended_at` is the pause moment when the timer was paused at the end.                                            |

`syncCurrentPage` ignores rereads, so deleting the last forward session cannot leave the book at the end of a reread.

## Starting a reread

`ReadingTimer::start` accepts a start page below the logged one. On the live page, stepping back below the starting page moves `start_page` down with it. When the session ends at or below `current_page`, `ReadingService::registerReread` saves it. A session that starts below `current_page` but ends past it is a normal forward session from the page after `current_page`.

## Reviewing a suspicious session

The limits live in `SessionReviewLimits` and travel to the page inside the timer props, so the browser applies the same numbers:

- more than 3 hours on the timer (`too_long`): the timer was probably left on;
- at least 20 pages gained at more than 150 pages an hour (`too_fast`): part of the jump was probably skipped.

When either applies, finishing shows the minutes and the pages actually read, prefilled and editable. The request carries `minutes` and `pages_read`; `pages_read` is clamped between 1 and the range. Without a flag, finishing stays one click.

## Known limits

- A session crossing midnight is dated by the day it ends.
- Manual logging (`POST /sessions`) still only moves forward; rereads come from the timer.
- Books without a page count have no pace.
