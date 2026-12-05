import { useId } from 'react';
import type { FormEvent, Ref } from 'react';
import { Button, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { SUGGESTION_TEXT_MAX_LENGTH } from './request-constants';

export function SuggestionRequestForm({
    text,
    fieldRef,
    isDisabled,
    isTextMissing,
    onTextChange,
    onSubmit,
}: {
    text: string;
    fieldRef: Ref<HTMLInputElement>;
    isDisabled: boolean;
    isTextMissing: boolean;
    onTextChange: (text: string) => void;
    onSubmit: (event: FormEvent) => void;
}) {
    const { t } = useTranslation();
    const fieldId = useId();
    const warningId = useId();

    return (
        <form onSubmit={onSubmit} className="flex flex-col gap-3">
            <label
                htmlFor={fieldId}
                className="font-display text-heading font-extrabold"
            >
                {t('Peça um livro')}
            </label>
            <div className="flex items-center gap-2">
                <Input
                    id={fieldId}
                    ref={fieldRef}
                    type="text"
                    value={text}
                    maxLength={SUGGESTION_TEXT_MAX_LENGTH}
                    onChange={(event) => onTextChange(event.target.value)}
                    placeholder={t('algo curto como Ishiguro, para as férias')}
                    disabled={isDisabled}
                    aria-invalid={isTextMissing}
                    aria-describedby={isTextMissing ? warningId : undefined}
                    className="h-12 min-w-0 flex-1 text-body"
                />
                <Button
                    type="submit"
                    size="lg"
                    disabled={isDisabled}
                    className="whitespace-nowrap"
                >
                    {t('Pedir')}
                </Button>
            </div>
            {isTextMissing && (
                <p
                    id={warningId}
                    className="text-caption font-semibold text-danger"
                >
                    {t('Escreva o que você procura')}
                </p>
            )}
        </form>
    );
}
