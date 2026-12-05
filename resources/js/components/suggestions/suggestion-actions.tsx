import { router } from '@inertiajs/react';
import { Button } from '@/components/form';
import { MenuItem, MoreMenu } from '@/components/menu';
import type { Choosing } from '@/components/suggestion-editions';
import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import { useTranslation } from '@/hooks/use-translation';
import { accept, alreadyRead } from '@/routes/suggestions';
import type { Suggestion } from '@/types';

export function SuggestionActions({
    suggestion,
    disabled,
    options,
    onChoose,
    onDismiss,
}: {
    suggestion: Suggestion;
    disabled: boolean;
    options: RequestOptions;
    onChoose: (choice: Choosing) => void;
    onDismiss: () => void;
}) {
    const { t } = useTranslation();

    function markAsRead() {
        if (suggestion.has_editions) {
            onChoose('read');

            return;
        }

        router.visit(alreadyRead(suggestion.id), options);
    }

    return (
        <div className="flex flex-wrap items-center gap-2">
            <Button
                variant="secondary"
                size="sm"
                disabled={disabled}
                onClick={() =>
                    suggestion.has_editions
                        ? onChoose('want')
                        : router.visit(accept(suggestion.id), options)
                }
            >
                {t('Quero ler')}
            </Button>
            <MoreMenu>
                {(close) => (
                    <MenuItem
                        onClick={() => {
                            close();

                            if (!disabled) {
                                markAsRead();
                            }
                        }}
                    >
                        {t('Já li')}
                    </MenuItem>
                )}
            </MoreMenu>
            <Button
                variant="text"
                size="sm"
                disabled={disabled}
                onClick={onDismiss}
            >
                {t('Sem interesse')}
            </Button>
        </div>
    );
}
