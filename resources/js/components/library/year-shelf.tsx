import { Spine } from '@/components/bookcase/spine';
import { ShelfWall } from '@/components/bookcase/shelf-wall';
import { PulledBook } from '@/components/library/pulled-book';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import type { YearShelfSection } from '@/lib/shelf/year-sections';
import type { LibraryBook } from '@/types';

const LEANING_CLASS = 'origin-bottom-right rotate-5';

function titleOf(
    section: YearShelfSection,
    t: (key: TranslationKey) => string,
): string {
    if (section.year !== null) {
        return String(section.year);
    }

    return section.kind === 'open' ? t('Em aberto') : t('Sem data');
}

/** One year of reading, or the open shelf; the pulled book opens its panel below the planks. */
export function YearShelf({
    section,
    width,
    scale,
    pulledId,
    onTogglePull,
    onLogReading,
}: {
    section: YearShelfSection;
    width: number;
    scale: number;
    pulledId: number | null;
    onTogglePull: (bookId: number) => void;
    onLogReading: (bookId: number) => void;
}) {
    const { t, plural, number } = useTranslation();
    const title = titleOf(section, t);
    const pulledBook: LibraryBook | undefined = section.books.find(
        (book) => book.id === pulledId,
    );

    return (
        <section aria-label={title} className="flex flex-col gap-3">
            <header className="flex items-baseline gap-3">
                <h2 className="font-display text-title font-bold">{title}</h2>
                <span className="text-caption text-muted">
                    {plural(section.books.length, 'livro', 'livros')}
                </span>
                <span className="ml-auto font-mono text-caption text-muted tabular-nums">
                    {t(':pages pág.', { pages: number(section.pages) })}
                </span>
            </header>
            <ShelfWall
                books={section.books}
                width={width}
                scale={scale}
                renderBook={(book) => (
                    <Spine
                        key={book.id}
                        book={book}
                        scale={scale}
                        onSelect={() => onTogglePull(book.id)}
                        isSelected={book.id === pulledId}
                        className={
                            book.id === section.leaningBookId
                                ? LEANING_CLASS
                                : undefined
                        }
                    />
                )}
            />
            {pulledBook && (
                <PulledBook book={pulledBook} onLogReading={onLogReading} />
            )}
        </section>
    );
}
