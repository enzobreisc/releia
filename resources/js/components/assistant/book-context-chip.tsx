import { Link } from '@inertiajs/react';
import { IconButton } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { show } from '@/routes/books';
import type { OpenBook } from '@/types';

export function BookContextChip({
    book,
    onRemove,
}: {
    book: OpenBook;
    onRemove: () => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="inline-flex max-w-full items-center gap-1 rounded-full bg-active pl-3.5 text-caption font-semibold text-secondary">
            <Link
                href={show.url(book.id)}
                className="min-w-0 truncate rounded-full py-1.5 hover:text-text focus-visible:outline-2 focus-visible:outline-accent"
            >
                {t('Sobre: :title', { title: book.title })}
            </Link>
            <IconButton
                label={t('Tirar o livro da conversa')}
                variant="plain"
                size="sm"
                onClick={onRemove}
            >
                ×
            </IconButton>
        </div>
    );
}
