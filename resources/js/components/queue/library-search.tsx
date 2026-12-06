import { router } from '@inertiajs/react';
import type { RefObject } from 'react';
import { useState } from 'react';
import { BookCover } from '@/components/book-cover';
import { Button, Chip, Field, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { matchCandidates } from '@/lib/queue';
import { store as storeQueueItem } from '@/routes/queue';
import type { QueueCandidate } from '@/types/queue';

export function LibrarySearch({
    candidates,
    inputRef,
}: {
    candidates: QueueCandidate[];
    inputRef: RefObject<HTMLInputElement | null>;
}) {
    const { t } = useTranslation();
    const [query, setQuery] = useState('');
    const [hasFocus, setHasFocus] = useState(false);
    const matches = matchCandidates(candidates, query);
    const isListOpen = hasFocus || query.trim() !== '';

    function addToQueue(candidate: QueueCandidate) {
        router.post(
            storeQueueItem.url(),
            { book_id: candidate.id },
            { preserveScroll: true },
        );
        setQuery('');
        inputRef.current?.focus();
    }

    return (
        <section
            aria-label={t('Adicionar da biblioteca')}
            className="flex flex-col gap-3"
            onFocus={() => setHasFocus(true)}
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    setHasFocus(false);
                }
            }}
        >
            <Field label={t('Adicionar da biblioteca')}>
                <Input
                    ref={inputRef}
                    type="search"
                    value={query}
                    placeholder={t('Buscar por título ou autor')}
                    onChange={(event) => setQuery(event.target.value)}
                    className="max-w-xl"
                />
            </Field>

            {isListOpen && matches.length === 0 && (
                <p className="text-body text-muted">
                    {t('Nenhum livro encontrado.')}
                </p>
            )}

            {isListOpen && matches.length > 0 && (
                <ul className="flex flex-col">
                    {matches.map((candidate) => (
                        <li
                            key={candidate.id}
                            className="flex items-center gap-4 border-t border-border py-3 first:border-t-0"
                        >
                            <BookCover
                                src={candidate.cover_url}
                                title={candidate.title}
                                author={candidate.authors}
                                className="w-9"
                            />
                            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                                <span className="truncate text-body font-bold">
                                    {candidate.title}
                                </span>
                                <span className="truncate text-caption font-medium text-muted">
                                    {candidate.authors ||
                                        t('Autor desconhecido')}
                                </span>
                            </span>
                            {candidate.is_reread && (
                                <Chip tone="accent">{t('Quero reler')}</Chip>
                            )}
                            <Button
                                variant="secondary"
                                size="sm"
                                aria-label={t('Adicionar :title', {
                                    title: candidate.title,
                                })}
                                onMouseDown={(event) => event.preventDefault()}
                                onClick={() => addToQueue(candidate)}
                            >
                                {t('Adicionar')}
                            </Button>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
