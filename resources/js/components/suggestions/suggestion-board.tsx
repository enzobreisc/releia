import { Link } from '@inertiajs/react';
import { SectionTitle } from '@/components/page-header';
import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import type { SuggestionDismissals } from '@/hooks/use-suggestion-dismissals';
import { useTranslation } from '@/hooks/use-translation';
import { index as libraryIndex } from '@/routes/library';
import type { Suggestion } from '@/types';
import { EmptyState } from './empty-state';
import { SuggestionList } from './suggestion-list';

export function SuggestionBoard({
    pending,
    hasSources,
    isDisabled,
    options,
    dismissals,
}: {
    pending: Suggestion[];
    hasSources: boolean;
    isDisabled: boolean;
    options: RequestOptions;
    dismissals: SuggestionDismissals;
}) {
    const { t } = useTranslation();
    const title = t('Pelo que você leu · :count', { count: pending.length });

    return (
        <section aria-label={title} className="flex flex-col gap-3.5">
            <SectionTitle>{title}</SectionTitle>
            <PendingPanel
                pending={pending}
                hasSources={hasSources}
                isDisabled={isDisabled}
                options={options}
                dismissals={dismissals}
            />
        </section>
    );
}

function PendingPanel({
    pending,
    hasSources,
    isDisabled,
    options,
    dismissals,
}: {
    pending: Suggestion[];
    hasSources: boolean;
    isDisabled: boolean;
    options: RequestOptions;
    dismissals: SuggestionDismissals;
}) {
    const { t } = useTranslation();

    if (pending.length > 0 || dismissals.dismissal !== null) {
        return (
            <SuggestionList
                suggestions={pending}
                dismissals={dismissals}
                isDisabled={isDisabled}
                options={options}
            />
        );
    }

    if (!hasSources) {
        return (
            <EmptyState>
                {t(
                    'Avalie livros com 4 ou 5 estrelas, ou adicione livros a Quero ler ou à lista de compras, para receber sugestões.',
                )}{' '}
                <Link
                    href={libraryIndex.url()}
                    className="text-link hover:underline"
                >
                    {t('Ir para a biblioteca')}
                </Link>
            </EmptyState>
        );
    }

    return (
        <EmptyState>
            {t(
                'Nenhuma sugestão por enquanto. Para procurar outros livros, peça ao assistente.',
            )}
        </EmptyState>
    );
}
