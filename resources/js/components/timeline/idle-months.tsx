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
        <div className="flex flex-col gap-0.5 border-l border-border pl-3 text-caption">
            <p className="font-semibold text-muted">
                {capitalize(list(names))}
            </p>
            {readings.map(({ reading, startedHere }) => (
                <p key={reading.id} className="text-muted/80">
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
