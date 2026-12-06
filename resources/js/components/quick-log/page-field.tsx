import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { bumpPage, PAGE_BUMPS } from '@/lib/session';
import { cn } from '@/lib/utils';
import { pageInputClass } from './constants';

export function PageField({
    label,
    name,
    value,
    pages,
    gainLabel,
    error,
    onChange,
}: {
    label: string;
    name: string;
    value: string;
    pages: number | null;
    gainLabel: string;
    error?: string;
    onChange: (value: string) => void;
}) {
    const { t } = useTranslation();
    const page = Number(value) || 0;
    const caption =
        pages === null
            ? gainLabel
            : t('de :pages · :gain', { pages, gain: gainLabel });

    return (
        <div className="flex flex-col items-center gap-2">
            <label className="flex flex-col items-center gap-1 text-caption font-bold text-muted in-data-mobile:text-body">
                {label}
                <input
                    name={name}
                    type="number"
                    inputMode="numeric"
                    autoFocus
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    onFocus={(event) => event.target.select()}
                    className={cn(
                        pageInputClass,
                        'font-mono text-hero text-text in-data-mobile:text-8xl',
                    )}
                />
            </label>
            <p className="text-caption font-medium text-muted in-data-mobile:text-body">
                {caption}
            </p>
            <div className="flex flex-wrap justify-center gap-1.5">
                {PAGE_BUMPS.map((bump) => (
                    <Button
                        key={bump}
                        variant="secondary"
                        size="sm"
                        onClick={() =>
                            onChange(String(bumpPage(page, bump, pages)))
                        }
                    >
                        +{bump}
                    </Button>
                ))}
                {pages !== null && (
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={() => onChange(String(pages))}
                    >
                        {t('Terminei')}
                    </Button>
                )}
            </div>
            {error && (
                <p className="text-caption font-semibold text-danger in-data-mobile:text-body">
                    {error}
                </p>
            )}
        </div>
    );
}
