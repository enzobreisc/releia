import type { ReactNode } from 'react';
import { packRows, shelfItemKey } from '@/lib/shelf/layout';
import { SHELF_BOOK_MAX_HEIGHT } from '@/lib/shelf/spine-size';
import type { SpineBook } from '@/types';

const WALL_PADDING = 20;
const RAIL_INSET = 8;
const EMPTY_ROW_HEIGHT = 72;
const WALL_BACKGROUND =
    'radial-gradient(120% 90% at 50% 0%, var(--color-elevated), var(--color-surface) 55%, var(--color-bg))';
const PLANK_SHADOW =
    'inset 0 1px 0 rgb(255 255 255 / .1), 0 22px 26px -10px rgb(0 0 0 / .85)';

/** The board the books rest on, under every row of a shelf. */
export function ShelfPlank() {
    return (
        <div
            aria-hidden
            className="h-3.5 rounded-b-xs bg-linear-to-b from-active to-surface"
            style={{ boxShadow: PLANK_SHADOW }}
        />
    );
}

/** Lays books in rows on a dim wall; each row stands on its own plank. */
export function ShelfWall({
    books,
    width,
    scale,
    renderBook,
    emptyLabel,
}: {
    books: SpineBook[];
    width: number;
    scale: number;
    renderBook: (book: SpineBook) => ReactNode;
    emptyLabel?: ReactNode;
}) {
    const rows = packRows(
        books,
        width - 2 * (WALL_PADDING + RAIL_INSET),
        scale,
    );
    const rowHeight = Math.round(SHELF_BOOK_MAX_HEIGHT * scale);

    return (
        <div
            className="flex flex-col rounded-sm px-5 pt-5 inset-ring inset-ring-border"
            style={{ background: WALL_BACKGROUND }}
        >
            {rows.map((row) => (
                <div key={shelfItemKey(row[0])} className="flex flex-col">
                    <div
                        className="flex items-end"
                        style={{
                            minHeight: rowHeight,
                            paddingInline: RAIL_INSET,
                        }}
                    >
                        {row.map((item) =>
                            item.kind === 'book' ? (
                                renderBook(item.book)
                            ) : (
                                <div
                                    key={shelfItemKey(item)}
                                    className="flex flex-col-reverse"
                                >
                                    {item.books.map(renderBook)}
                                </div>
                            ),
                        )}
                    </div>
                    <div className="-mx-5">
                        <ShelfPlank />
                    </div>
                </div>
            ))}
            {rows.length === 0 && (
                <p
                    className="flex items-center justify-center pb-3.5 font-mono text-caption text-faint"
                    style={{ minHeight: EMPTY_ROW_HEIGHT }}
                >
                    {emptyLabel}
                </p>
            )}
        </div>
    );
}
