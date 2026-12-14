import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { BookMove } from '@/components/bookcase';
import type { ShelfSection } from '@/lib/shelf/sections';
import { move, posture } from '@/routes/books';
import { destroy } from '@/routes/bookshelves';
import type { SpineBook } from '@/types';

type NamedShelf = { id: number; name: string };

/** `null` is the dialog for a new shelf; a shelf is the one being renamed. */
type NameDialog = { shelf: NamedShelf | null };

export function useBookcaseEditing() {
    const [nameDialog, setNameDialog] = useState<NameDialog | null>(null);

    function moveBook({ bookId, beforeBookId, shelfId }: BookMove) {
        router.patch(
            move(bookId).url,
            { before_book_id: beforeBookId, bookshelf_id: shelfId },
            { preserveScroll: true },
        );
    }

    function toggleBookPosture(book: SpineBook) {
        router.patch(
            posture(book.id).url,
            { is_lying_down: !book.is_lying_down },
            { preserveScroll: true },
        );
    }

    function removeShelf(section: ShelfSection) {
        if (section.shelfId !== null) {
            router.delete(destroy.url(section.shelfId), {
                preserveScroll: true,
            });
        }
    }

    function renameShelf(section: ShelfSection) {
        if (section.shelfId !== null && section.name !== null) {
            setNameDialog({
                shelf: { id: section.shelfId, name: section.name },
            });
        }
    }

    return {
        nameDialog,
        moveBook,
        toggleBookPosture,
        removeShelf,
        renameShelf,
        addShelf: () => setNameDialog({ shelf: null }),
        closeNameDialog: () => setNameDialog(null),
    };
}
