import { SlideLabel } from '@/components/wrapped/wrapped-slide';
import { useTranslation } from '@/hooks/use-translation';
import { capitalize } from '@/lib/utils';
import type { NamedCount, ReadingRef } from '@/types';

type Plural = ReturnType<typeof useTranslation>['plural'];

function StatRow({
    label,
    value,
    detail,
}: {
    label: string;
    value: string;
    detail?: string;
}) {
    return (
        <div className="flex min-w-0 flex-col gap-1.5 border-t border-current/20 py-3.5">
            <span className="text-label font-bold tracking-[0.08em] uppercase opacity-75">
                {label}
            </span>
            <span className="font-display text-heading leading-tight font-bold break-words">
                {value}
            </span>
            {detail && (
                <span className="line-clamp-2 text-caption opacity-80">
                    {detail}
                </span>
            )}
        </div>
    );
}

function readingDetail(reading: ReadingRef, plural: Plural): string {
    return [
        reading.days !== null ? plural(reading.days, 'dia', 'dias') : null,
        reading.pages !== null ? plural(reading.pages, 'pág', 'págs') : null,
    ]
        .filter(Boolean)
        .join(' · ');
}

export function NumbersSlide({
    genre,
    fastest,
    longest,
    bestMonth,
    rereads,
}: {
    genre: NamedCount | null;
    fastest: ReadingRef | null;
    longest: ReadingRef | null;
    bestMonth: NamedCount | null;
    rereads: string[];
}) {
    const { t, plural, translateText } = useTranslation();

    return (
        <>
            <SlideLabel>{t('Em números')}</SlideLabel>
            <StatRow
                label={t('Gênero favorito')}
                value={genre ? translateText(genre.label) : '—'}
                detail={
                    genre ? plural(genre.count, 'livro', 'livros') : undefined
                }
            />
            <StatRow
                label={t('Mais rápido')}
                value={fastest?.title ?? '—'}
                detail={fastest ? readingDetail(fastest, plural) : undefined}
            />
            <StatRow
                label={t('Mais longo')}
                value={longest?.title ?? '—'}
                detail={longest ? readingDetail(longest, plural) : undefined}
            />
            <StatRow
                label={t('Melhor mês')}
                value={bestMonth ? capitalize(bestMonth.label) : '—'}
                detail={
                    bestMonth
                        ? plural(
                              bestMonth.count,
                              'livro concluído',
                              'livros concluídos',
                          )
                        : undefined
                }
            />
            {rereads.length > 0 && (
                <StatRow
                    label={t('Releituras')}
                    value={plural(rereads.length, 'releitura', 'releituras')}
                    detail={rereads.join(' · ')}
                />
            )}
        </>
    );
}
