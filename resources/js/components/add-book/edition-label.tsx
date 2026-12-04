import { isBrazilianIsbn } from '@/lib/editions';
import type { Candidate } from '@/types';

export function EditionLabel({
    edition,
    meta,
}: {
    edition: Candidate;
    meta: (string | number | null | undefined)[];
}) {
    return (
        <>
            <span className="min-w-0 flex-1 text-caption font-bold">
                {edition.publisher ?? edition.title}
                {meta.length > 0 && (
                    <span className="text-caption font-normal text-muted">
                        {' '}
                        · {meta.join(' · ')}
                    </span>
                )}
            </span>
            {isBrazilianIsbn(edition.isbn_13) && (
                <span className="text-label text-link">pt-BR</span>
            )}
            <span className="font-mono text-caption text-muted">
                {edition.isbn_13}
            </span>
        </>
    );
}
