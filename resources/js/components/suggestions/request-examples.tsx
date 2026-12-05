import { buttonClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { REQUEST_EXAMPLES } from './request-constants';

export function RequestExamples({
    isDisabled,
    onPick,
}: {
    isDisabled: boolean;
    onPick: (example: string) => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-2">
            <span className="text-caption font-semibold text-muted">
                {t('Exemplos')}
            </span>
            <div className="flex flex-wrap gap-2">
                {REQUEST_EXAMPLES.map((example) => (
                    <button
                        key={example}
                        type="button"
                        disabled={isDisabled}
                        onClick={() => onPick(example)}
                        className={buttonClass({
                            variant: 'secondary',
                            size: 'sm',
                        })}
                    >
                        {t(example)}
                    </button>
                ))}
            </div>
        </div>
    );
}
