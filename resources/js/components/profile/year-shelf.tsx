import { Bookcase } from '@/components/bookcase';
import { useTranslation } from '@/hooks/use-translation';
import { unshelvedSection } from '@/lib/shelf/sections';
import type { SpineBook } from '@/types';

export function YearShelf({
    books,
    year,
    goal,
}: {
    books: SpineBook[];
    year: number;
    goal: number | null;
}) {
    const { t, plural, number } = useTranslation();
    const emptySlots = goal === null ? 0 : Math.max(0, goal - books.length);

    if (books.length === 0 && emptySlots === 0) {
        return (
            <p className="text-body text-muted">
                {t('Nenhum livro terminado em :year.', { year })}
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            <p className="text-caption text-muted">
                {goal === null
                    ? plural(books.length, 'livro lido', 'livros lidos')
                    : t(':finished de :goal livros · meta de :year', {
                          finished: number(books.length),
                          goal: number(goal),
                          year,
                      })}
            </p>
            {books.length > 0 && (
                <Bookcase sections={[unshelvedSection(books)]} />
            )}
            {emptySlots > 0 && (
                <ul aria-hidden="true" className="flex flex-wrap gap-2">
                    {Array.from({ length: emptySlots }, (_, slot) => (
                        <li
                            key={slot}
                            className="h-24 w-8 rounded-xs border border-dashed border-muted"
                        />
                    ))}
                </ul>
            )}
        </div>
    );
}
