import { BookCover } from '@/components/book-cover';
import { SlideLabel } from '@/components/wrapped/wrapped-slide';
import { useTranslation } from '@/hooks/use-translation';
import type { ReadingRef } from '@/types';

function TopRow({
    position,
    reading,
}: {
    position: number;
    reading: ReadingRef;
}) {
    const { t, number } = useTranslation();

    return (
        <li className="flex min-w-0 items-center gap-3 border-t border-current/20 py-3">
            <span className="w-4 shrink-0 font-mono text-caption font-bold">
                {number(position)}
            </span>
            <BookCover
                src={reading.cover_url}
                title={reading.title}
                className="w-11"
            />
            <span className="flex min-w-0 flex-col gap-1">
                <span className="line-clamp-2 font-display text-title leading-tight font-bold break-words">
                    {reading.title}
                </span>
                {reading.rating !== null && (
                    <span className="text-caption opacity-80">
                        {t('nota :rating', { rating: number(reading.rating) })}
                    </span>
                )}
            </span>
        </li>
    );
}

export function TopSlide({ readings }: { readings: ReadingRef[] }) {
    const { t } = useTranslation();

    return (
        <>
            <SlideLabel>{t('Seus 5 melhores do ano')}</SlideLabel>
            {readings.length === 0 ? (
                <p className="text-body opacity-80">
                    {t('Nenhum livro avaliado neste ano.')}
                </p>
            ) : (
                <ol className="flex flex-col">
                    {readings.map((reading, index) => (
                        <TopRow
                            key={reading.id}
                            position={index + 1}
                            reading={reading}
                        />
                    ))}
                </ol>
            )}
        </>
    );
}
