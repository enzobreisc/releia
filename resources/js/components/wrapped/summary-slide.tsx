import { SlideFigure, SlideLabel } from '@/components/wrapped/wrapped-slide';
import { useTranslation } from '@/hooks/use-translation';

export function SummarySlide({
    year,
    booksRead,
    pagesRead,
    pagesPerDay,
}: {
    year: number;
    booksRead: number;
    pagesRead: number;
    pagesPerDay: number | null;
}) {
    const { t, pluralWord, number } = useTranslation();

    return (
        <>
            <SlideLabel>{t('Seu ano em livros · :year', { year })}</SlideLabel>
            <SlideFigure
                value={number(booksRead)}
                label={pluralWord(booksRead, 'livro lido', 'livros lidos')}
            />
            <SlideFigure
                value={number(pagesRead)}
                label={pluralWord(pagesRead, 'página', 'páginas')}
            />
            {pagesPerDay !== null && (
                <p className="text-body opacity-80">
                    {t(':pages páginas por dia', {
                        pages: number(pagesPerDay, 1),
                    })}
                </p>
            )}
        </>
    );
}
