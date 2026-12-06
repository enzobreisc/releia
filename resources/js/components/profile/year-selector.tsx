import { router } from '@inertiajs/react';
import { Chip, Segmented } from '@/components/form';
import { show as profileShow } from '@/routes/profile';

const YEAR_PROPS = ['year', 'year_books', 'calendar', 'year_summary'];

function selectYear(option: string) {
    router.get(
        profileShow.url(),
        { year: option },
        {
            only: YEAR_PROPS,
            preserveScroll: true,
            preserveState: true,
            replace: true,
        },
    );
}

export function YearSelector({
    years,
    year,
}: {
    years: number[];
    year: number;
}) {
    if (years.length === 1) {
        return <Chip>{year}</Chip>;
    }

    return (
        <div className="max-w-full overflow-x-auto">
            <Segmented
                options={years.map((option) => ({
                    value: String(option),
                    label: String(option),
                }))}
                value={String(year)}
                onChange={selectYear}
            />
        </div>
    );
}
