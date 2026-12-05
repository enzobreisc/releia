import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

type ChartBar = {
    label: string;
    name: string;
    value: number;
};

const MAX_BAR_HEIGHT_PX = 160;
const EMPTY_BAR_HEIGHT_PX = 2;
const MIN_MAX_VALUE = 1;

/** Compact notation keeps values like "1,2 mil" inside a 12-column chart on a 400px screen. */
export function BarChart({
    bars,
    ariaLabel,
}: {
    bars: ChartBar[];
    ariaLabel: string;
}) {
    const { number, languageTag } = useTranslation();
    const compact = new Intl.NumberFormat(languageTag, {
        notation: 'compact',
        maximumFractionDigits: 1,
    });
    const max = Math.max(MIN_MAX_VALUE, ...bars.map((bar) => bar.value));
    const columns = {
        gridTemplateColumns: `repeat(${bars.length}, minmax(0, 1fr))`,
    };

    return (
        <div className="flex min-w-0 flex-col gap-2">
            <div
                role="img"
                aria-label={ariaLabel}
                className="grid h-[200px] items-end gap-1 border-b border-strong"
                style={columns}
            >
                {bars.map((bar) => (
                    <div
                        key={bar.label}
                        title={`${bar.name}: ${number(bar.value)}`}
                        className="flex h-full min-w-0 flex-col items-center justify-end gap-1.5"
                    >
                        <span className="max-w-full truncate font-mono text-label text-secondary">
                            {bar.value > 0 ? compact.format(bar.value) : ''}
                        </span>
                        <span
                            className={cn(
                                'w-full max-w-7 rounded-t-[4px]',
                                bar.value === 0
                                    ? 'bg-strong'
                                    : bar.value === max
                                      ? 'bg-accent'
                                      : 'bg-heat-2',
                            )}
                            style={{
                                height: `${barHeightPx(bar.value, max)}px`,
                            }}
                        />
                    </div>
                ))}
            </div>
            <div
                className="grid gap-1 text-center font-mono text-label text-muted"
                style={columns}
            >
                {bars.map((bar) => (
                    <span key={bar.label} className="truncate">
                        {bar.label}
                    </span>
                ))}
            </div>
        </div>
    );
}

function barHeightPx(value: number, max: number): number {
    return value > 0
        ? Math.round((value / max) * MAX_BAR_HEIGHT_PX)
        : EMPTY_BAR_HEIGHT_PX;
}
