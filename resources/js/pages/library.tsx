import { Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { cardClass } from '@/components/card';
import { buttonClass, Segmented } from '@/components/form';
import { PlusIcon } from '@/components/icons';
import { LibraryCard } from '@/components/library/library-card';
import {
    LibraryControls,
    type LibraryFilters,
} from '@/components/library/library-controls';
import { BookcaseActions } from '@/components/library/library-bookcase';
import {
    LibraryShelves,
    type ShelfMode,
} from '@/components/library/library-shelves';
import { LogReadingDialog } from '@/components/library/log-reading-dialog';
import { SpineScanDialog } from '@/components/spine-scan/spine-scan-dialog';
import { PageHeader } from '@/components/page-header';
import { useBookcaseEditing } from '@/hooks/use-bookcase-editing';
import { useDebouncer } from '@/hooks/use-debouncer';
import { useSpineScan } from '@/hooks/use-spine-scan';
import { useStored } from '@/hooks/use-stored';
import { useTranslation } from '@/hooks/use-translation';
import { create as addBook } from '@/routes/books';
import { index as libraryIndex } from '@/routes/library';
import type {
    BookcaseShelf,
    HomeReading,
    LibraryBook,
    Shelf,
    SpineBook,
} from '@/types';

type LibraryProps = {
    books: LibraryBook[];
    bookcase: BookcaseShelf[];
    shelves: Shelf[];
    genres: string[];
    filters: LibraryFilters;
    in_progress: HomeReading[];
    total_pages: number;
};

type View = 'grid' | 'shelf';

const SEARCH_DELAY_MS = 250;

export default function Library({
    books,
    bookcase,
    shelves,
    genres,
    filters,
    in_progress,
    total_pages,
}: LibraryProps) {
    const { t, plural, number } = useTranslation();
    const [view, setView] = useStored<View>('library.view', 'grid');
    const [shelfMode, setShelfMode] = useStored<ShelfMode>(
        'library.shelfMode',
        'year',
    );
    const [search, setSearch] = useState(filters.q);
    const [loggingBookId, setLoggingBookId] = useState<number | null>(null);
    const searchRef = useRef<HTMLInputElement>(null);
    const searchDebouncer = useDebouncer(SEARCH_DELAY_MS);
    const editing = useBookcaseEditing();
    const spineScan = useSpineScan(books);
    const isShelfView = view === 'shelf';
    const total = shelves[0]?.count ?? 0;
    const loggingReading = in_progress.find(
        (reading) => reading.book_id === loggingBookId,
    );
    const bookCount = plural(total, 'livro', 'livros');

    function apply(changes: Partial<LibraryFilters>) {
        searchDebouncer.cancel();
        const next = { ...filters, q: search, ...changes };

        router.get(
            libraryIndex.url(),
            {
                q: next.q || undefined,
                genre: next.genre || undefined,
                shelf: next.shelf || undefined,
                sort: next.sort === 'recent' ? undefined : next.sort,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }

    function onSearch(value: string) {
        setSearch(value);
        searchDebouncer.schedule(() => apply({ q: value }));
    }

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.metaKey && event.key.toLowerCase() === 'f') {
                event.preventDefault();
                searchRef.current?.focus();
                searchRef.current?.select();
            }
        }

        window.addEventListener('keydown', onKeyDown);

        return () => window.removeEventListener('keydown', onKeyDown);
    }, []);

    return (
        <>
            <PageHeader
                title={t('Biblioteca')}
                label={t('Acervo')}
                description={
                    isShelfView
                        ? `${bookCount} · ${t(':pages pág.', { pages: number(total_pages) })}`
                        : bookCount
                }
                actions={
                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Segmented
                            value={view}
                            onChange={(next) => setView(next as View)}
                            options={[
                                { value: 'grid', label: t('Capas') },
                                { value: 'shelf', label: t('Estante') },
                            ]}
                        />
                        {isShelfView && (
                            <Segmented
                                value={shelfMode}
                                onChange={(next) =>
                                    setShelfMode(next as ShelfMode)
                                }
                                options={[
                                    { value: 'year', label: t('Ano') },
                                    {
                                        value: 'own',
                                        label: t('Minhas prateleiras'),
                                    },
                                ]}
                            />
                        )}
                        {isShelfView && shelfMode === 'own' && (
                            <BookcaseActions
                                editing={editing}
                                onScanSpines={spineScan.startQueue}
                            />
                        )}
                        <Link href={addBook.url()} className={buttonClass()}>
                            <PlusIcon /> {t('Adicionar livro')}
                        </Link>
                    </div>
                }
            />

            <LibraryControls
                shelves={shelves}
                filters={filters}
                genres={genres}
                search={search}
                searchRef={searchRef}
                showSort={!isShelfView}
                onSearch={onSearch}
                onFilter={apply}
            />

            {books.length === 0 ? (
                <EmptyLibrary filtered={total > 0} />
            ) : isShelfView ? (
                <LibraryShelves
                    mode={shelfMode}
                    books={books}
                    bookcase={bookcase}
                    editing={editing}
                    onLogReading={setLoggingBookId}
                    onScan={(book: SpineBook) =>
                        spineScan.startWithBook(book.id)
                    }
                />
            ) : (
                <div className="grid grid-cols-[repeat(auto-fill,minmax(140px,1fr))] gap-x-5.5 gap-y-8 max-md:grid-cols-2">
                    {books.map((book) => (
                        <LibraryCard
                            key={book.id}
                            book={book}
                            onLogReading={setLoggingBookId}
                        />
                    ))}
                </div>
            )}

            {loggingReading && (
                <LogReadingDialog
                    reading={loggingReading}
                    onClose={() => setLoggingBookId(null)}
                />
            )}
            {spineScan.current !== null && (
                <SpineScanDialog
                    key={spineScan.current.id}
                    book={spineScan.current}
                    queue={spineScan.queue}
                    onClose={spineScan.close}
                />
            )}
        </>
    );
}

function EmptyLibrary({ filtered }: { filtered: boolean }) {
    const { t } = useTranslation();

    return (
        <div className={cardClass('flex flex-col items-start gap-4 p-6')}>
            <p className="text-body font-semibold text-muted">
                {filtered
                    ? t('Nenhum livro com esses filtros.')
                    : t('Sua biblioteca está vazia.')}
            </p>
            {!filtered && (
                <Link
                    href={addBook.url()}
                    className={buttonClass({ size: 'sm' })}
                >
                    <PlusIcon /> {t('Adicionar o primeiro livro')}
                </Link>
            )}
        </div>
    );
}
