import { cn } from '@/lib/utils';

export function PageSlider({
    pages,
    savedPage,
    typedPage,
    onChange,
    label,
}: {
    pages: number;
    savedPage: number;
    typedPage: number;
    onChange: (page: number) => void;
    label: string;
}) {
    const savedPercent = toPercent(savedPage, pages);
    const typedPercent = toPercent(Math.min(typedPage, pages), pages);

    return (
        <div className="relative h-5 w-full">
            <div className="absolute inset-x-0 top-1/2 h-1.5 -translate-y-1/2 overflow-hidden rounded-full bg-border">
                <span
                    className="absolute inset-y-0 left-0 bg-accent"
                    style={{ width: `${savedPercent}%` }}
                />
                {typedPage > savedPage && (
                    <span
                        className="absolute inset-y-0 bg-link/40"
                        style={{
                            left: `${savedPercent}%`,
                            width: `${typedPercent - savedPercent}%`,
                        }}
                    />
                )}
            </div>
            <input
                type="range"
                min={0}
                max={pages}
                value={Math.min(typedPage, pages)}
                aria-label={label}
                onChange={(event) => onChange(Number(event.target.value))}
                className={cn(
                    'absolute inset-0 m-0 w-full cursor-pointer appearance-none bg-transparent focus-visible:outline-none',
                    '[&::-webkit-slider-runnable-track]:h-full [&::-webkit-slider-runnable-track]:bg-transparent',
                    '[&::-webkit-slider-thumb]:mt-0.5 [&::-webkit-slider-thumb]:size-4.5 [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-text',
                    '[&::-moz-range-thumb]:size-4.5 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:border-0 [&::-moz-range-thumb]:bg-text [&::-moz-range-track]:bg-transparent',
                    '[&::-moz-range-thumb]:shadow-[0_0_0_4px_color-mix(in_oklab,var(--color-accent)_28%,transparent)] [&::-webkit-slider-thumb]:shadow-[0_0_0_4px_color-mix(in_oklab,var(--color-accent)_28%,transparent)]',
                    'focus-visible:[&::-moz-range-thumb]:shadow-[0_0_0_6px_color-mix(in_oklab,var(--color-accent)_55%,transparent)] focus-visible:[&::-webkit-slider-thumb]:shadow-[0_0_0_6px_color-mix(in_oklab,var(--color-accent)_55%,transparent)]',
                )}
            />
        </div>
    );
}

function toPercent(page: number, pages: number): number {
    return pages === 0 ? 0 : (page / pages) * 100;
}
