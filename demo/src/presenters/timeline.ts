import type {
    TimelineDailyPages,
    TimelineReading,
    TimelineYear,
} from '@/types';
import { authorNamesOf, bookCoverUrl } from '../domain/books';
import { sessionsOf } from '../domain/readings';
import type { ReadModel } from '../domain/read-model';
import { timelineYears, type TimelineEntry } from '../domain/timeline';
import { compareText } from '../support/collections';
import { dayOf } from '../support/day';

type TimelineProps = {
    today: string;
    years: TimelineYear[];
};

/** ReadingSession::pages, clamped at zero. */
function sessionPages(pageFrom: number, pageTo: number): number {
    return Math.max(0, pageTo - pageFrom + 1);
}

/** TimelinePresenter::dailyPages */
function dailyPagesOf(
    model: ReadModel,
    readingId: number,
): TimelineDailyPages[] {
    const pagesByDay = new Map<string, number>();

    for (const session of sessionsOf(model, readingId)) {
        const day = dayOf(session.read_on);
        pagesByDay.set(
            day,
            (pagesByDay.get(day) ?? 0) +
                sessionPages(session.page_from, session.page_to),
        );
    }

    return [...pagesByDay.entries()]
        .sort(([left], [right]) => compareText(left, right))
        .map(([day, pages]) => ({ day, pages }));
}

/** TimelinePresenter::entry */
function timelineReading(
    model: ReadModel,
    entry: TimelineEntry,
): TimelineReading {
    const { reading, book } = entry;

    return {
        id: reading.id,
        book_id: book.id,
        title: book.title,
        authors: authorNamesOf(model, book.id),
        cover_url: bookCoverUrl(book),
        pages: book.pages,
        rating: reading.rating,
        status: reading.status,
        is_reread: entry.isReread,
        started_at: entry.startedOn,
        finished_at: entry.endedOn,
        daily_pages: dailyPagesOf(model, reading.id),
    };
}

export function timelineProps(model: ReadModel): TimelineProps {
    return {
        today: model.today,
        years: timelineYears(model).map(({ year, entries }) => ({
            year,
            readings: entries.map((entry) => timelineReading(model, entry)),
        })),
    };
}
