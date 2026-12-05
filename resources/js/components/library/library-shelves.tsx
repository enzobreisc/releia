import type { BookcaseEditing } from '@/components/library/library-bookcase';
import { LibraryBookcase } from '@/components/library/library-bookcase';
import { YearView } from '@/components/library/year-view';
import type { BookcaseShelf, LibraryBook } from '@/types';

export type ShelfMode = 'year' | 'own';

/** The shelf view is either the year shelves or the bookcase the reader arranged. */
export function LibraryShelves({
    mode,
    books,
    bookcase,
    isFiltered,
    editing,
    onLogReading,
}: {
    mode: ShelfMode;
    books: LibraryBook[];
    bookcase: BookcaseShelf[];
    isFiltered: boolean;
    editing: BookcaseEditing;
    onLogReading: (bookId: number) => void;
}) {
    if (mode === 'year') {
        return <YearView books={books} onLogReading={onLogReading} />;
    }

    return (
        <LibraryBookcase
            books={books}
            shelves={bookcase}
            isFiltered={isFiltered}
            editing={editing}
        />
    );
}
