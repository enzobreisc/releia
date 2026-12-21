import { Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { SessionReviewReason } from '@/lib/session';
import { reviewMessage } from '@/lib/session-review';

type SessionReviewFieldsProps = {
    reason: SessionReviewReason;
    pagesGained: number;
    seconds: number;
    minutes: string;
    pagesRead: string;
    onMinutesChange: (value: string) => void;
    onPagesReadChange: (value: string) => void;
};

const SECONDS_PER_HOUR = 3600;
const SECONDS_PER_MINUTE = 60;

export function SessionReviewFields({
    reason,
    pagesGained,
    seconds,
    minutes,
    pagesRead,
    onMinutesChange,
    onPagesReadChange,
}: SessionReviewFieldsProps) {
    const { t } = useTranslation();
    const message = reviewMessage(t, reason, {
        hours: Math.floor(seconds / SECONDS_PER_HOUR),
        pages: pagesGained,
        minutes: Math.round(seconds / SECONDS_PER_MINUTE),
    });

    return (
        <div className="flex flex-col gap-3.5">
            <p role="status" className="text-body font-semibold text-secondary">
                {message}
            </p>
            <div className="grid grid-cols-2 gap-3.5">
                <Field label={t('Minutos lidos')}>
                    <Input
                        type="number"
                        min={1}
                        value={minutes}
                        onChange={(event) =>
                            onMinutesChange(event.target.value)
                        }
                    />
                </Field>
                <Field label={t('Páginas lidas de fato')}>
                    <Input
                        type="number"
                        min={1}
                        max={pagesGained}
                        value={pagesRead}
                        onChange={(event) =>
                            onPagesReadChange(event.target.value)
                        }
                    />
                </Field>
            </div>
        </div>
    );
}
