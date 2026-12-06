import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Button, Field, Select } from '@/components/form';
import { SectionGroup } from '@/components/section-group';
import { useTranslation } from '@/hooks/use-translation';
import { store as pinBook } from '@/routes/profile/pins';
import { PinnedCover } from './pinned-cover';
import type { PinOption, PinnedBook } from './types';

export function PinnedSection({
    pinned,
    options,
    limit,
}: {
    pinned: PinnedBook[];
    options: PinOption[];
    limit: number;
}) {
    const { t, number } = useTranslation();
    const errors = usePage<{ errors: Record<string, string> }>().props.errors;
    const [organizing, setOrganizing] = useState(false);
    const canPin = pinned.length < limit && options.length > 0;
    const isEmpty = pinned.length === 0;

    return (
        <SectionGroup
            label={t('Livros fixados · :count de :limit', {
                count: number(pinned.length),
                limit: number(limit),
            })}
            action={
                isEmpty && !organizing ? undefined : (
                    <button
                        type="button"
                        onClick={() => setOrganizing(!organizing)}
                        className="text-caption font-bold text-link hover:underline"
                    >
                        {organizing ? t('Pronto') : t('Organizar fixados')}
                    </button>
                )
            }
        >
            <div className="flex flex-wrap gap-3">
                {pinned.map((book) => (
                    <PinnedCover
                        key={book.id}
                        book={book}
                        organizing={organizing}
                    />
                ))}
                {organizing && canPin && <PinPicker options={options} />}
            </div>

            {isEmpty && !organizing && canPin && (
                <EmptyPinned onStart={() => setOrganizing(true)} />
            )}
            {isEmpty && !canPin && (
                <p className="text-body text-muted">
                    {t(
                        'Adicione livros à biblioteca para fixar os seus favoritos aqui.',
                    )}
                </p>
            )}
            {errors?.book_id && (
                <p className="text-body text-danger">{errors.book_id}</p>
            )}
        </SectionGroup>
    );
}

function EmptyPinned({ onStart }: { onStart: () => void }) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col items-start gap-3">
            <p className="text-body text-muted">
                {t('Nenhum livro fixado ainda.')}
            </p>
            <Button variant="secondary" onClick={onStart}>
                {t('Fixar livros')}
            </Button>
        </div>
    );
}

function PinPicker({ options }: { options: PinOption[] }) {
    const { t } = useTranslation();

    return (
        <Field label={t('Fixar outro livro')} className="w-60 max-w-full">
            <Select
                defaultValue=""
                onChange={(event) => {
                    if (event.target.value === '') {
                        return;
                    }

                    router.post(
                        pinBook.url(),
                        { book_id: event.target.value },
                        { preserveScroll: true },
                    );
                }}
            >
                <option value="" disabled>
                    {t('Escolha um livro…')}
                </option>
                {options.map((option) => (
                    <option key={option.id} value={option.id}>
                        {option.title}
                    </option>
                ))}
            </Select>
        </Field>
    );
}
