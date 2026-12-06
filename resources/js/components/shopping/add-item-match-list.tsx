import { BookCover } from '@/components/book-cover';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { Candidate } from '@/types/library';
import type { ShoppingMatches } from '@/types/queue';

export function AddItemMatchList({
    matches,
    picked,
    onPick,
}: {
    matches: ShoppingMatches;
    picked: string | null;
    onPick: (candidate: Candidate) => void;
}) {
    const { t } = useTranslation();

    if (matches.items.length === 0) {
        return (
            <p className="text-body text-muted">
                {t(
                    'Nenhuma correspondência para “:query”. Preencha os dados à mão abaixo.',
                    { query: matches.query },
                )}
            </p>
        );
    }

    return (
        <ul
            className="flex max-h-72 flex-col gap-2 overflow-y-auto"
            aria-label={t('Correspondências')}
        >
            {matches.items.map((candidate) => {
                const key = candidate.isbn_13 ?? candidate.title;

                return (
                    <li key={key}>
                        <button
                            type="button"
                            onClick={() => onPick(candidate)}
                            aria-pressed={picked === key}
                            className={cn(
                                'flex w-full items-center gap-3 rounded-sm bg-bg p-2 text-left inset-ring inset-ring-border hover:bg-active',
                                picked === key &&
                                    'bg-active inset-ring-primary',
                            )}
                        >
                            <BookCover
                                src={candidate.cover_url}
                                title={candidate.title}
                                author={candidate.authors.join(', ')}
                                className="w-9"
                            />
                            <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                                <span className="text-body font-semibold break-words">
                                    {candidate.title}
                                </span>
                                <span className="truncate text-caption text-muted">
                                    {candidate.authors.join(', ') ||
                                        t('Autor não informado')}
                                    {candidate.publisher &&
                                        ` · ${candidate.publisher}`}
                                    {candidate.published_year &&
                                        ` · ${candidate.published_year}`}
                                    {candidate.isbn_13 &&
                                        ` · ISBN ${candidate.isbn_13}`}
                                </span>
                            </span>
                            {candidate.library_id !== null && (
                                <span className="text-label text-muted">
                                    {t('já na biblioteca')}
                                </span>
                            )}
                        </button>
                    </li>
                );
            })}
        </ul>
    );
}
