import { Link } from '@inertiajs/react';
import { BookCover } from '@/components/book-cover';
import { cardClass } from '@/components/card';
import { useReadingNote } from '@/hooks/use-reading-note';
import { show as bookShow } from '@/routes/books';
import type { ReadingRef } from '@/types';

export function HighlightBook({
    label,
    reading,
}: {
    label: string;
    reading: ReadingRef | null;
}) {
    const note = useReadingNote(reading);

    if (reading === null) {
        return null;
    }

    return (
        <Link
            href={bookShow.url(reading.id)}
            className={cardClass('flex min-w-0 items-center gap-3.5 p-4')}
        >
            <BookCover
                src={reading.cover_url}
                title={reading.title}
                className="w-10"
            />
            <span className="flex min-w-0 flex-col gap-0.5">
                <span className="text-caption font-bold text-muted first-letter:uppercase">
                    {label}
                </span>
                <span className="text-body font-extrabold">
                    {reading.title}
                </span>
                {note && (
                    <span className="text-caption text-muted">{note}</span>
                )}
            </span>
        </Link>
    );
}
