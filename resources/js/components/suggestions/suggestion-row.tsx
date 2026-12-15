import { BookCover } from '@/components/book-cover';
import { Chip } from '@/components/form';
import { SuggestionEditions } from '@/components/suggestion-editions';
import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import { useSuggestionChoice } from '@/hooks/use-suggestion-choice';
import { useTranslation } from '@/hooks/use-translation';
import type { Suggestion } from '@/types';
import { SuggestionActions } from './suggestion-actions';

export function SuggestionRow({
    suggestion,
    disabled,
    options,
    onDismiss,
}: {
    suggestion: Suggestion;
    disabled: boolean;
    options: RequestOptions;
    onDismiss: () => void;
}) {
    const { t } = useTranslation();
    const choice = useSuggestionChoice();
    const pages =
        suggestion.pages === null
            ? null
            : t(':pages págs', { pages: suggestion.pages });
    const details = [suggestion.authors, pages].filter(Boolean);

    return (
        <article className="flex flex-col gap-3 py-4.5">
            <div className="flex flex-wrap items-start gap-x-4 gap-y-3">
                <BookCover
                    src={suggestion.cover_url}
                    title={suggestion.title}
                    author={suggestion.authors}
                    className="w-16"
                />
                <div className="flex min-w-0 flex-1 basis-64 flex-col gap-1.5">
                    <h3 className="font-display text-title font-extrabold">
                        {suggestion.title}
                    </h3>
                    {details.length > 0 && (
                        <p className="text-caption font-semibold text-secondary">
                            {details.join(' · ')}
                        </p>
                    )}
                    <p className="truncate text-caption font-medium text-muted">
                        {capitalized(suggestion.reason)}
                    </p>
                    {suggestion.origin !== null && (
                        <Chip className="self-start">
                            {suggestion.origin === 'same_author'
                                ? t('Mesmo autor')
                                : t('Do assistente')}
                        </Chip>
                    )}
                </div>
                <SuggestionActions
                    suggestion={suggestion}
                    disabled={disabled}
                    options={options}
                    onChoose={choice.choose}
                    onDismiss={onDismiss}
                />
            </div>
            {choice.choosing && (
                <SuggestionEditions
                    key={choice.choosing}
                    id={suggestion.id}
                    disabled={disabled}
                    options={options}
                    mode={choice.choosing}
                    onCancel={choice.close}
                />
            )}
        </article>
    );
}

function capitalized(text: string): string {
    return text.charAt(0).toUpperCase() + text.slice(1);
}
