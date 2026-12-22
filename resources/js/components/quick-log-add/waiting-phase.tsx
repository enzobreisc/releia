import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { BookCover } from '@/components/book-cover';
import { Button, Input } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { add } from '@/routes/quick-log';
import type { BookCard } from '@/types';
import { ScanNextLink } from './scan-next-link';

export function WaitingPhase({
    added,
    isInvalid,
}: {
    added: BookCard[];
    isInvalid: boolean;
}) {
    const { t, plural } = useTranslation();
    const [isbn, setIsbn] = useState('');

    function lookUp(event: FormEvent) {
        event.preventDefault();
        router.get(add.url(), { isbn });
    }

    return (
        <div className="flex flex-1 flex-col gap-5.5">
            {isInvalid && (
                <p className="text-body font-semibold text-danger">
                    {t('Esse código não é um ISBN.')}
                </p>
            )}

            {added.length > 0 ? (
                <section className="flex flex-col gap-2">
                    <div className="flex flex-col gap-0.5">
                        <strong className="text-title">
                            {added.length}{' '}
                            {plural(added.length, 'livro', 'livros')}{' '}
                            {t('nesta rodada')}
                        </strong>
                        <span className="text-caption text-muted">
                            {t('A biblioteca do Mac já está atualizada.')}
                        </span>
                    </div>
                    <ul className="flex flex-col border-t border-border">
                        {added.map((book) => (
                            <li
                                key={book.id}
                                className="flex items-center gap-3 border-b border-border py-2.5"
                            >
                                <BookCover
                                    src={book.cover_url}
                                    title={book.title}
                                    className="w-8"
                                />
                                <div className="flex min-w-0 flex-1 flex-col">
                                    <span className="truncate text-body font-bold">
                                        {book.title}
                                    </span>
                                    <span className="truncate text-caption text-muted">
                                        {book.authors}
                                    </span>
                                </div>
                                <span className="text-caption font-semibold text-secondary">
                                    {book.status_label}
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>
            ) : (
                <p className="text-body text-secondary">
                    {t(
                        'Escaneie o código de barras de um livro para adicioná-lo.',
                    )}
                </p>
            )}

            <form onSubmit={lookUp} className="flex gap-2">
                <Input
                    value={isbn}
                    inputMode="numeric"
                    aria-label={t('ISBN')}
                    placeholder={t('Digitar um ISBN')}
                    onChange={(event) => setIsbn(event.target.value)}
                    className="h-12 flex-1"
                />
                <Button
                    type="submit"
                    variant="secondary"
                    size="lg"
                    disabled={isbn.trim() === ''}
                >
                    {t('Buscar')}
                </Button>
            </form>

            <div className="mt-auto">
                <ScanNextLink
                    label={
                        added.length > 0
                            ? t('Escanear o próximo')
                            : t('Escanear um livro')
                    }
                />
            </div>
        </div>
    );
}
