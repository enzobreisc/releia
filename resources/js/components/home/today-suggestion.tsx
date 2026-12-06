import { router } from '@inertiajs/react';
import { useState } from 'react';
import { BookCover } from '@/components/book-cover';
import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { SuggestionEditions } from '@/components/suggestion-editions';
import type { Choosing } from '@/components/suggestion-editions';
import { useTranslation } from '@/hooks/use-translation';
import { accept, dismiss } from '@/routes/suggestions';
import type { Suggestion } from '@/types';

export function TodaySuggestion({ suggestion }: { suggestion: Suggestion }) {
    const { t } = useTranslation();
    const options = { preserveScroll: true };
    const [choosing, setChoosing] = useState<Choosing | null>(null);

    return (
        <section
            aria-labelledby="suggestion-title"
            className={cardClass(
                'flex min-w-0 flex-col gap-4 self-start p-4.5',
            )}
        >
            <div className="flex flex-wrap items-center gap-4">
                <BookCover
                    src={suggestion.cover_url}
                    title={suggestion.title}
                    author={suggestion.authors}
                    className="w-16"
                />
                <div className="flex min-w-0 flex-[1_1_180px] flex-col gap-1.5">
                    <h2 id="suggestion-title" className="section-label">
                        {t('Sugestão de hoje')}
                    </h2>
                    <p className="text-body font-semibold">
                        {suggestion.title}
                        {suggestion.authors && (
                            <span className="text-secondary">
                                {' '}
                                · {suggestion.authors}
                            </span>
                        )}
                    </p>
                    <p className="text-caption font-medium text-muted">
                        {suggestion.based_on === null
                            ? t('Por quê: :reason', {
                                  reason: suggestion.reason,
                              })
                            : t('Por quê: :reason · parecido com :book', {
                                  reason: suggestion.reason,
                                  book: suggestion.based_on,
                              })}
                    </p>
                </div>
                <div className="flex shrink-0 items-center gap-2">
                    <Button
                        variant="secondary"
                        size="sm"
                        onClick={() =>
                            suggestion.has_editions
                                ? setChoosing('want')
                                : router.visit(accept(suggestion.id), options)
                        }
                    >
                        {t('Quero ler')}
                    </Button>
                    <Button
                        variant="text"
                        size="sm"
                        onClick={() =>
                            router.visit(dismiss(suggestion.id), options)
                        }
                    >
                        {t('Sem interesse')}
                    </Button>
                </div>
            </div>
            {choosing && (
                <SuggestionEditions
                    key={choosing}
                    id={suggestion.id}
                    disabled={false}
                    options={options}
                    mode={choosing}
                    onCancel={() => setChoosing(null)}
                />
            )}
        </section>
    );
}
