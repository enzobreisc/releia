import type { BookcaseEditing } from '@/components/library/library-bookcase';
import { LibraryBookcase } from '@/components/library/library-bookcase';
import { YearView } from '@/components/library/year-view';
import type { BookcaseShelf, LibraryBook, SpineBook } from '@/types';

export type ShelfMode = 'year' | 'own';

/** The shelf view is either the year shelves or the bookcase the reader arranged. */
export function LibraryShelves({
    mode,
    books,
    bookcase,
    editing,
    onLogReading,
    onScan,
}: {
    mode: ShelfMode;
    books: LibraryBook[];
    bookcase: BookcaseShelf[];
    editing: BookcaseEditing;
    onLogReading: (bookId: number) => void;
    onScan: (book: SpineBook) => void;
}) {
    if (mode === 'year') {
        return <YearView books={books} onLogReading={onLogReading} />;
    }

    return (
        <LibraryBookcase
            books={books}
            shelves={bookcase}
            editing={editing}
            onScan={onScan}
        />
    );
}
