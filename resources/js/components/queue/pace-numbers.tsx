import { useTranslation } from '@/hooks/use-translation';
import { totalPagesOf } from '@/lib/queue';
import type { Pace, QueueEntry } from '@/types/queue';

const UNKNOWN_VALUE = '—';

export function PaceNumbers({
    pace,
    items,
}: {
    pace: Pace;
    items: QueueEntry[];
}) {
    const { t, number, shortDate } = useTranslation();
    const totalPages = totalPagesOf(items);
    const lastFinish = items.at(-1)?.finishes_on ?? null;
    const bookCount = items.length;

    const figures = [
        {
            value: number(pace.pages_per_day, 1),
            caption: pace.from_sessions
                ? t('págs por dia, o seu ritmo')
                : t('págs por dia, ritmo padrão'),
        },
        {
            value: totalPages === null ? UNKNOWN_VALUE : number(totalPages),
            caption:
                bookCount === 1
                    ? t('págs em :count livro', { count: bookCount })
                    : t('págs em :count livros', { count: bookCount }),
        },
        {
            value:
                pace.queue_days === null
                    ? UNKNOWN_VALUE
                    : `~${pace.queue_days}`,
            caption:
                pace.queue_days === null || lastFinish === null
                    ? t('dias para ler tudo')
                    : t('dias para ler tudo, até ~:date', {
                          date: shortDate(lastFinish),
                      }),
        },
    ];

    return (
        <dl className="flex flex-wrap gap-x-14 gap-y-6">
            {figures.map((figure) => (
                <div
                    key={figure.caption}
                    className="flex flex-col-reverse gap-1.5"
                >
                    <dt className="text-caption font-semibold text-muted">
                        {figure.caption}
                    </dt>
                    <dd className="font-display text-display font-bold tabular-nums">
                        {figure.value}
                    </dd>
                </div>
            ))}
        </dl>
    );
}
