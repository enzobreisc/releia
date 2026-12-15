import { useTranslation } from '@/hooks/use-translation';
import type { ProfileTotals } from './types';

export function ReaderTotals({ totals }: { totals: ProfileTotals }) {
    const { t, number, plural } = useTranslation();
    const figures = [
        { label: t('Livros lidos'), value: number(totals.books_read) },
        { label: t('Páginas lidas'), value: number(totals.pages_read) },
        {
            label: t('Maior sequência'),
            value: plural(totals.longest_streak, 'dia', 'dias'),
        },
    ];

    return (
        <dl className="grid grid-cols-3 gap-4 border-t border-border pt-8">
            {figures.map((figure) => (
                <div key={figure.label} className="flex flex-col gap-2">
                    <dt className="section-label">{figure.label}</dt>
                    <dd className="font-display text-display leading-none font-extrabold whitespace-nowrap tabular-nums max-md:text-title xl:text-hero">
                        {figure.value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
