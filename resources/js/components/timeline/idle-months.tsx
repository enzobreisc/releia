import { useTranslation } from '@/hooks/use-translation';
import type { IdleReading } from '@/lib/timeline';
import { capitalize } from '@/lib/utils';

export function IdleMonths({
    months,
    readings,
}: {
    months: number[];
    readings: IdleReading[];
}) {
    const { t, list, longMonthName, shortDate } = useTranslation();
    const names = [...months].reverse().map(longMonthName);

    return (
        <div className="flex flex-col gap-1 px-1 text-caption">
            <p className="font-bold text-secondary">
                {capitalize(list(names))}
            </p>
            {readings.map(({ reading, startedHere }) => (
                <p key={reading.id} className="text-muted">
                    {startedHere
                        ? t(':title começou em :date.', {
                              title: reading.title,
                              date: shortDate(reading.started_at),
                          })
                        : t(':title já estava em andamento.', {
                              title: reading.title,
                          })}
                </p>
            ))}
        </div>
    );
}
