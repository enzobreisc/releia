import { useId } from 'react';
import type { FormEvent, KeyboardEvent, RefObject } from 'react';
import { Button, controlClass } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

export function Composer({
    text,
    fieldRef,
    isDisabled,
    remaining,
    isCounterVisible,
    maxLength,
    serverError,
    onTextChange,
    onSubmit,
}: {
    text: string;
    fieldRef: RefObject<HTMLTextAreaElement | null>;
    isDisabled: boolean;
    remaining: number;
    isCounterVisible: boolean;
    maxLength: number;
    serverError: string | null;
    onTextChange: (value: string) => void;
    onSubmit: () => void;
}) {
    const { t, plural } = useTranslation();
    const errorId = useId();
    const isSendDisabled = isDisabled || text.trim() === '';

    function submitForm(event: FormEvent) {
        event.preventDefault();
        onSubmit();
    }

    function submitOnEnter(event: KeyboardEvent<HTMLTextAreaElement>) {
        if (
            event.key === 'Enter' &&
            !event.shiftKey &&
            !event.nativeEvent.isComposing
        ) {
            event.preventDefault();
            onSubmit();
        }
    }

    return (
        <form onSubmit={submitForm} className="flex flex-col gap-2">
            <div className="flex items-end gap-2">
                <textarea
                    ref={fieldRef}
                    aria-label={t('Mensagem para o assistente')}
                    aria-invalid={serverError !== null}
                    aria-describedby={serverError ? errorId : undefined}
                    rows={1}
                    value={text}
                    maxLength={maxLength}
                    disabled={isDisabled}
                    placeholder={t(
                        'Pergunte sobre seus livros, notas e leituras',
                    )}
                    onChange={(event) => onTextChange(event.target.value)}
                    onKeyDown={submitOnEnter}
                    className={cn(
                        controlClass,
                        'field-sizing-content max-h-40 min-h-12 flex-1 resize-none rounded-md px-4.5 py-3 leading-relaxed',
                    )}
                />
                <Button
                    type="submit"
                    size="lg"
                    disabled={isSendDisabled}
                    className="whitespace-nowrap disabled:opacity-70 disabled:hover:bg-primary"
                >
                    {t('Enviar')}
                </Button>
            </div>
            {isCounterVisible && (
                <p className="text-right text-caption text-muted tabular-nums">
                    {plural(
                        remaining,
                        'caractere restante',
                        'caracteres restantes',
                    )}
                </p>
            )}
            {serverError && (
                <p
                    id={errorId}
                    className="text-caption font-semibold text-danger"
                >
                    {serverError}
                </p>
            )}
            <p className="text-center text-caption text-muted">
                {t('Modelo local no seu computador. Nada sai daqui.')}
            </p>
        </form>
    );
}
