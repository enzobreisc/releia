import { Bookcase } from '@/components/bookcase';
import { useTranslation } from '@/hooks/use-translation';
import { unshelvedSection } from '@/lib/shelf/sections';
import type { SpineBook } from '@/types';

export function YearShelf({
    books,
    year,
}: {
    books: SpineBook[];
    year: number;
}) {
    const { t, plural } = useTranslation();

    if (books.length === 0) {
        return (
            <p className="text-body text-muted">
                {t('Nenhum livro terminado em :year.', { year })}
            </p>
        );
    }

    return (
        <div className="flex flex-col gap-3">
            <p className="text-caption text-muted">
                {plural(books.length, 'livro lido', 'livros lidos')}
            </p>
            <Bookcase sections={[unshelvedSection(books)]} />
        </div>
    );
}
