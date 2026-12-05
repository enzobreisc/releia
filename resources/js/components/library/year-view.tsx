import { useMemo, useState } from 'react';
import { YearShelf } from '@/components/library/year-shelf';
import { useElementWidth } from '@/hooks/use-element-width';
import { buildYearSections } from '@/lib/shelf/year-sections';
import type { LibraryBook } from '@/types';

const NARROW_WIDTH = 640;
const NARROW_SCALE = 0.78;

/** Read-only shelves by year; one book is pulled out at a time, and Escape puts it back. */
export function YearView({
    books,
    onLogReading,
}: {
    books: LibraryBook[];
    onLogReading: (bookId: number) => void;
}) {
    const [ref, width] = useElementWidth();
    const [pulledId, setPulledId] = useState<number | null>(null);
    const sections = useMemo(() => buildYearSections(books), [books]);
    const scale = width < NARROW_WIDTH ? NARROW_SCALE : 1;

    function togglePull(bookId: number) {
        setPulledId((current) => (current === bookId ? null : bookId));
    }

    return (
        <div
            ref={ref}
            className="flex flex-col gap-10"
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    setPulledId(null);
                }
            }}
        >
            {sections.map((section) => (
                <YearShelf
                    key={section.key}
                    section={section}
                    width={width}
                    scale={scale}
                    pulledId={pulledId}
                    onTogglePull={togglePull}
                    onLogReading={onLogReading}
                />
            ))}
        </div>
    );
}
