import { Link } from '@inertiajs/react';
import { buttonClass } from '@/components/form';
import { PageHeader } from '@/components/page-header';
import { SuggestionBoard } from '@/components/suggestions/suggestion-board';
import { useSuggestionDismissals } from '@/hooks/use-suggestion-dismissals';
import { useSuggestionRequests } from '@/hooks/use-suggestion-requests';
import { useTranslation } from '@/hooks/use-translation';
import { index as assistantIndex } from '@/routes/assistant';
import type { Suggestion } from '@/types';

type SuggestionsProps = {
    suggestions: Suggestion[];
    hasSources: boolean;
};

export default function Suggestions({
    suggestions,
    hasSources,
}: SuggestionsProps) {
    const { t, plural } = useTranslation();
    const requests = useSuggestionRequests();
    const dismissals = useSuggestionDismissals(requests.options);

    return (
        <div className="flex flex-col gap-8">
            <PageHeader
                title={t('Sugestões')}
                description={plural(
                    suggestions.length,
                    'sugestão pendente',
                    'sugestões pendentes',
                )}
                actions={
                    <Link
                        href={assistantIndex.url()}
                        className={buttonClass({
                            variant: 'secondary',
                            size: 'sm',
                        })}
                    >
                        {t('Pedir ao assistente')}
                    </Link>
                }
            />

            <SuggestionBoard
                pending={suggestions}
                hasSources={hasSources}
                isDisabled={requests.isBusy}
                options={requests.options}
                dismissals={dismissals}
            />
        </div>
    );
}
