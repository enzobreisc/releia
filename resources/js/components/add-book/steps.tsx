import { useTranslation } from '@/hooks/use-translation';
import type { TranslationKey } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const STEP_LABELS: TranslationKey[] = [
    'buscar',
    'escolher edição',
    'revisar e salvar',
];
const SEARCH_STEP = 1;
const REVIEW_STEP = 3;

export function Steps({ editing }: { editing: boolean }) {
    const { t } = useTranslation();
    const current = editing ? REVIEW_STEP : SEARCH_STEP;

    return (
        <ol
            aria-label={t('Etapas')}
            className="flex flex-wrap gap-x-3 gap-y-1 max-md:flex-nowrap"
        >
            {STEP_LABELS.map((label, index) => {
                const active = index + 1 === current;

                return (
                    <li
                        key={label}
                        aria-current={active ? 'step' : undefined}
                        className={cn(
                            'flex items-center gap-2 text-caption text-muted max-md:whitespace-nowrap',
                            active && 'font-semibold text-text',
                        )}
                    >
                        <span className="font-mono text-label max-md:hidden">
                            {index + 1}
                        </span>
                        {t(label)}
                    </li>
                );
            })}
        </ol>
    );
}
