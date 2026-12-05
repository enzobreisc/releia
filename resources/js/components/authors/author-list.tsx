import { AUTHOR_ROW_GRID, AuthorRow } from '@/components/authors/author-row';
import { cardClass } from '@/components/card';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { AuthorIndexEntry } from '@/types';

export function AuthorList({ authors }: { authors: AuthorIndexEntry[] }) {
    const { t } = useTranslation();

    return (
        <div className={cardClass('flex flex-col overflow-hidden')}>
            <div
                className={cn(
                    'hidden border-b border-border px-5 py-3 text-label font-bold text-muted md:grid',
                    AUTHOR_ROW_GRID,
                )}
            >
                <span>{t('Autor')}</span>
                <span>{t('Livros')}</span>
                <span>{t('Lidos')}</span>
                <span>{t('Nota média')}</span>
                <span>{t('Última leitura')}</span>
            </div>
            {authors.map((author) => (
                <AuthorRow key={author.id} author={author} />
            ))}
        </div>
    );
}
