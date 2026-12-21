import { BookCover } from '@/components/book-cover';
import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { Candidate } from '@/types';
import { ScanNextLink } from './scan-next-link';
import { StatusChoice } from './status-choice';
import { useScannedBookForm } from './use-scanned-book-form';

export function ConfirmPhase({ candidate }: { candidate: Candidate }) {
    const { t, number } = useTranslation();
    const { form, chooseStatus, submit } = useScannedBookForm(
        candidate,
        candidate.isbn_13,
    );
    const details = [
        candidate.publisher,
        candidate.pages === null
            ? null
            : t(':pages pág.', { pages: number(candidate.pages) }),
    ].filter(Boolean);

    return (
        <form onSubmit={submit} className="flex flex-1 flex-col gap-5.5">
            <p className="text-caption font-semibold text-secondary">
                <span className="font-mono">{candidate.isbn_13}</span>{' '}
                {t('lido pelo código de barras')}
            </p>

            <div className="flex items-end gap-4.5">
                <BookCover
                    src={candidate.cover_url}
                    title={candidate.title}
                    author={candidate.authors[0]}
                    className="w-28"
                />
                <div className="flex min-w-0 flex-col gap-1">
                    <h2 className="font-display text-heading font-bold">
                        {candidate.title}
                    </h2>
                    <span className="text-body text-secondary">
                        {candidate.authors.join(', ')}
                    </span>
                    <span className="text-caption text-muted">
                        {details.join(' · ')}
                    </span>
                </div>
            </div>

            <StatusChoice value={form.data.status} onChange={chooseStatus} />

            {form.errors.isbn_13 && (
                <p className="text-body font-semibold text-danger">
                    {form.errors.isbn_13}
                </p>
            )}
            <p className="text-caption text-muted">
                {t('Dá para corrigir os dados depois, no Mac.')}
            </p>

            <div className="mt-auto flex flex-col gap-1">
                <Button type="submit" size="lg" disabled={form.processing}>
                    {t('Adicionar à biblioteca')}
                </Button>
                <ScanNextLink variant="text" label={t('Escanear outro')} />
            </div>
        </form>
    );
}
