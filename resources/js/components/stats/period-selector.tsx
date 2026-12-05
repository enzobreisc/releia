import { Chip, Segmented } from '@/components/form';
import { useStatsPeriod } from '@/hooks/use-stats-period';

export function PeriodSelector({
    years,
    selected,
}: {
    years: number[];
    selected: string;
}) {
    const { options, changePeriod } = useStatsPeriod(years);

    if (years.length === 1) {
        return <Chip>{years[0]}</Chip>;
    }

    return (
        <div className="max-w-full overflow-x-auto">
            <Segmented
                options={options}
                value={selected}
                onChange={changePeriod}
            />
        </div>
    );
}
