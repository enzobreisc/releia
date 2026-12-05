import { BookSection } from '@/components/book/book-section';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { BookDetail } from '@/types';

export function BookDetails({
    book,
    onEdit,
}: {
    book: BookDetail;
    onEdit: () => void;
}) {
    const { t, number, translateText } = useTranslation();
    const seriesName =
        book.series &&
        [book.series, book.series_position && `#${book.series_position}`]
            .filter(Boolean)
            .join(' ');
    const rows = [
        { label: t('Páginas'), value: book.pages && number(book.pages) },
        { label: t('Editora'), value: book.publisher },
        { label: t('Ano'), value: book.published_year },
        { label: t('Gênero'), value: book.genre && translateText(book.genre) },
        { label: t('ISBN'), value: book.isbn_13 },
        { label: t('Série'), value: seriesName },
    ].filter((row) => row.value);

    return (
        <BookSection id="details" title={t('Detalhes')}>
            <dl className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-x-6 gap-y-4">
                {rows.map((row) => (
                    <div key={row.label} className="flex flex-col gap-1">
                        <dt className="text-label font-bold text-muted">
                            {row.label}
                        </dt>
                        <dd className="text-body font-semibold text-text">
                            {row.value}
                        </dd>
                    </div>
                ))}
            </dl>
            <Button
                variant="text"
                size="sm"
                onClick={onEdit}
                className="self-start"
            >
                {t('Editar detalhes')}
            </Button>
        </BookSection>
    );
}
