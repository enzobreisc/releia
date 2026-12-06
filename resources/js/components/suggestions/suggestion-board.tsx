import { Link } from '@inertiajs/react';
import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { SectionTitle } from '@/components/page-header';
import type { RequestOptions } from '@/hooks/use-suggestion-requests';
import type { SuggestionDismissals } from '@/hooks/use-suggestion-dismissals';
import { useTranslation } from '@/hooks/use-translation';
import { index as libraryIndex } from '@/routes/library';
import type { Suggestion } from '@/types';
import { EmptyState } from './empty-state';
import { SuggestionList } from './suggestion-list';

export function SuggestionBoard({
    results,
    pending,
    showsResults,
    hasSources,
    isDisabled,
    options,
    canDropPageLimit,
    onDropPageLimit,
    answeredEveryBook,
    onAskAgain,
    dismissals,
}: {
    results: Suggestion[];
    pending: Suggestion[];
    showsResults: boolean;
    hasSources: boolean;
    isDisabled: boolean;
    options: RequestOptions;
    canDropPageLimit: boolean;
    onDropPageLimit: () => void;
    answeredEveryBook: boolean;
    onAskAgain: () => void;
    dismissals: SuggestionDismissals;
}) {
    const { t } = useTranslation();
    const pendingTitle = t('Pelo que você leu · :count', {
        count: pending.length,
    });

    return (
        <div className="flex flex-col gap-8">
            {showsResults && (
                <RequestSection
                    results={results}
                    isDisabled={isDisabled}
                    options={options}
                    canDropPageLimit={canDropPageLimit}
                    onDropPageLimit={onDropPageLimit}
                    answeredEveryBook={answeredEveryBook}
                    onAskAgain={onAskAgain}
                    dismissals={dismissals}
                />
            )}
            <section
                aria-label={pendingTitle}
                className="flex flex-col gap-3.5"
            >
                <SectionTitle>{pendingTitle}</SectionTitle>
                <PendingPanel
                    pending={pending}
                    hasSources={hasSources}
                    isDisabled={isDisabled}
                    options={options}
                    dismissals={dismissals}
                />
            </section>
        </div>
    );
}

function RequestSection({
    results,
    isDisabled,
    options,
    canDropPageLimit,
    onDropPageLimit,
    answeredEveryBook,
    onAskAgain,
    dismissals,
}: {
    results: Suggestion[];
    isDisabled: boolean;
    options: RequestOptions;
    canDropPageLimit: boolean;
    onDropPageLimit: () => void;
    answeredEveryBook: boolean;
    onAskAgain: () => void;
    dismissals: SuggestionDismissals;
}) {
    const { t } = useTranslation();
    const title = t('Do seu pedido · :count', { count: results.length });

    return (
        <section aria-label={title} className="flex flex-col gap-3.5">
            <SectionTitle>{title}</SectionTitle>
            {answeredEveryBook &&
            dismissals.dismissal?.section !== 'request' ? (
                <AnsweredPanel onAskAgain={onAskAgain} />
            ) : (
                <SuggestionList
                    section="request"
                    suggestions={results}
                    dismissals={dismissals}
                    isDisabled={isDisabled}
                    options={options}
                />
            )}
            {canDropPageLimit && (
                <Button
                    variant="secondary"
                    size="sm"
                    className="self-start"
                    disabled={isDisabled}
                    onClick={onDropPageLimit}
                >
                    {t('Tirar o limite de páginas')}
                </Button>
            )}
        </section>
    );
}

function AnsweredPanel({ onAskAgain }: { onAskAgain: () => void }) {
    const { t } = useTranslation();

    return (
        <div className={cardClass('flex flex-col items-start gap-3 p-4.5')}>
            <p className="text-body text-secondary">
                {t('Você já respondeu a todos os livros deste pedido.')}
            </p>
            <Button variant="secondary" size="sm" onClick={onAskAgain}>
                {t('Pedir de outro jeito')}
            </Button>
        </div>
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

    if (pending.length > 0 || dismissals.dismissal?.section === 'pending') {
        return (
            <SuggestionList
                section="pending"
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
                'Nenhuma sugestão por enquanto. Peça um livro acima para procurar.',
            )}
        </EmptyState>
    );
}
