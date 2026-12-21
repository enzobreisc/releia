import type { HomeProps, HomeReading, QueuedBook } from '@/types';
import type { ReadingRow, RecommendationRow } from '../state/types';
import { averagePagesPerReadingDay, pagesOn, streak } from '../domain/activity';
import {
    authorNamesOf,
    bookCoverUrl,
    bookOf,
    readingsOfBook,
} from '../domain/books';
import { dailyGoal, readingsInProgress, yearGoal } from '../domain/dashboard';
import { readerName } from '../domain/profile';
import type { ReadModel } from '../domain/read-model';
import { heatmap, indicators } from '../domain/stats';
import { yearPeriod } from '../domain/stats-period';
import { yearOf } from '../support/day';
import { liveSessionSummary } from './live-session';
import { readingHistory, readingSummary } from './reading';
import { recommendationCard } from './recommendation';

const QUEUE_PREVIEW_LIMIT = 3;

function queuedBooks(model: ReadModel): QueuedBook[] {
    return model.queueItems.slice(0, QUEUE_PREVIEW_LIMIT).map((item) => {
        const book = bookOf(model, item.book_id);

        return {
            book_id: book.id,
            title: book.title,
            authors: authorNamesOf(model, book.id),
            cover_url: bookCoverUrl(book),
            pages: book.pages,
        };
    });
}

/** The reading's place in its book's history, and the last finished reading before it. */
function historyAndPrevious(
    model: ReadModel,
    reading: ReadingRow,
): Pick<HomeReading, 'history' | 'previous'> {
    const readings = [...readingsOfBook(model, reading.book_id)].sort(
        (left, right) => left.id - right.id,
    );
    const position = readings.findIndex((item) => item.id === reading.id);
    const previous = readings
        .slice(0, position)
        .filter((item) => item.status === 'read')
        .at(-1);

    return {
        history: readingHistory(model, reading),
        previous:
            previous === undefined ? null : readingHistory(model, previous),
    };
}

export function homeReading(
    model: ReadModel,
    reading: ReadingRow,
): HomeReading {
    return {
        ...readingSummary(model, reading),
        ...historyAndPrevious(model, reading),
    };
}

export function homeProps(
    model: ReadModel,
    suggestion: RecommendationRow | null,
): HomeProps {
    const year = yearOf(model.today);
    const calendarYear = yearPeriod(year, model.today);
    const totals = indicators(model, calendarYear);

    return {
        reader_name: readerName(model),
        is_library_empty: model.state.tables.books.length === 0,
        reading: readingsInProgress(model).map((reading) =>
            homeReading(model, reading),
        ),
        goal: yearGoal(model),
        today: {
            pages: pagesOn(model, model.today),
            average: averagePagesPerReadingDay(model),
            goal: dailyGoal(model),
            streak: streak(model),
        },
        live_session: liveSessionSummary(model),
        queue: queuedBooks(model),
        calendar: heatmap(model, calendarYear),
        calendar_summary: {
            reading_days: totals.reading_days,
            pages: totals.pages_read,
        },
        suggestion:
            suggestion === null ? null : recommendationCard(model, suggestion),
    };
}
