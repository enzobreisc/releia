import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { NamedCount } from '@/types';

function hasDistinctCounts(genres: NamedCount[]): boolean {
    return new Set(genres.map((genre) => genre.count)).size >= 2;
}

function segmentClass(count: number, leaderCount: number): string {
    return count === leaderCount ? 'bg-accent' : 'bg-heat-2';
}

export function GenreBreakdown({ genres }: { genres: NamedCount[] }) {
    const { translateText, number } = useTranslation();
    const rows = genres.map((genre) => ({
        key: genre.label,
        label: translateText(genre.label),
        count: genre.count,
    }));

    if (!hasDistinctCounts(genres)) {
        return (
            <ul className="flex flex-col gap-2 text-body">
                {rows.map((row) => (
                    <li key={row.key}>
                        {row.label} · {number(row.count)}
                    </li>
                ))}
            </ul>
        );
    }

    const leaderCount = Math.max(...genres.map((genre) => genre.count));

    return (
        <div className="flex flex-col gap-3">
            <div className="flex h-3 gap-0.5 overflow-hidden rounded-[4px]">
                {rows.map((row) => (
                    <span
                        key={row.key}
                        title={`${row.label}: ${number(row.count)}`}
                        className={cn(
                            'h-full min-w-0',
                            segmentClass(row.count, leaderCount),
                        )}
                        style={{ flexGrow: row.count, flexBasis: 0 }}
                    />
                ))}
            </div>
            <ul className="flex flex-wrap gap-x-4 gap-y-2 text-caption">
                {rows.map((row) => (
                    <li key={row.key} className="flex items-center gap-1.5">
                        <span
                            className={cn(
                                'size-2.5 rounded-[2px]',
                                segmentClass(row.count, leaderCount),
                            )}
                        />
                        {row.label}
                        <span className="font-mono text-muted">
                            {number(row.count)}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}
