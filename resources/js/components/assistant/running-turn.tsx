import { Chip } from '@/components/form';
import { CheckIcon } from '@/components/icons';
import { Markdown } from '@/components/markdown';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { TURN_CHIP_CLASS } from './tool-chips';
import { UserBubble } from './user-bubble';

export function RunningTurn({
    question,
    steps,
    partial,
}: {
    question: string | null;
    steps: string[];
    partial: string;
}) {
    const { t } = useTranslation();
    const activeIndex = steps.length - 1;

    return (
        <div className="flex flex-col gap-4">
            {question !== null && <UserBubble text={question} />}
            <div aria-live="polite" className="flex flex-col gap-3">
                <div className="flex flex-wrap gap-1.5">
                    {steps.map((step, index) => (
                        <Chip
                            key={`${index}-${step}`}
                            className={TURN_CHIP_CLASS}
                        >
                            {index === activeIndex ? (
                                <span
                                    aria-hidden="true"
                                    className="size-2 animate-pulse rounded-full bg-accent motion-reduce:animate-none"
                                />
                            ) : (
                                <CheckIcon
                                    width={12}
                                    height={12}
                                    className="text-accent"
                                />
                            )}
                            <span
                                className={cn(
                                    index === activeIndex && 'text-text',
                                )}
                            >
                                {step}
                            </span>
                        </Chip>
                    ))}
                </div>
                {partial === '' && (
                    <p className="text-body text-secondary">
                        {t('Respondendo…')}
                    </p>
                )}
            </div>
            {partial !== '' && <Markdown source={partial} untrusted />}
        </div>
    );
}
