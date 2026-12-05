import { useTranslation } from '@/hooks/use-translation';
import { type BookSquareState, calculateBookSquares } from '@/lib/forecast';
import { cn } from '@/lib/utils';
import type { Forecast } from '@/types';

const ONE_BOOK_PER_SQUARE = 1;

const SQUARE_CLASSES: Record<BookSquareState, string> = {
    read: 'bg-accent',
    projected: 'bg-accent/35',
    remaining: 'outline outline-1 -outline-offset-1 outline-border',
};

export function BookSquares({ forecast }: { forecast: Forecast }) {
    const { t, plural, number } = useTranslation();
    const { booksPerSquare, states } = calculateBookSquares(forecast);
    const legend = [
        plural(forecast.books, 'livro lido', 'livros lidos'),
        t('previsão :count', { count: number(forecast.projection) }),
        ...(forecast.goal === null
            ? []
            : [t('meta :count', { count: number(forecast.goal) })]),
    ].join(' · ');

    return (
        <div className="flex flex-col gap-3">
            <div
                role="img"
                aria-label={legend}
                className="flex flex-wrap gap-1"
            >
                {states.map((state, index) => (
                    <span
                        key={index}
                        className={cn(
                            'size-3.5 rounded-[3px]',
                            SQUARE_CLASSES[state],
                        )}
                    />
                ))}
            </div>
            <p className="text-caption text-muted">{legend}</p>
            {booksPerSquare > ONE_BOOK_PER_SQUARE && (
                <p className="text-caption text-faint">
                    {t('cada quadrado vale :books', {
                        books: plural(booksPerSquare, 'livro', 'livros'),
                    })}
                </p>
            )}
        </div>
    );
}
