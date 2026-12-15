import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Field, Select } from '@/components/form';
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
                {!organizing &&
                    canPin &&
                    Array.from({ length: limit - pinned.length }, (_, slot) => (
                        <EmptyPinSlot
                            key={slot}
                            onClick={() => setOrganizing(true)}
                        />
                    ))}
                {organizing && canPin && <PinPicker options={options} />}
            </div>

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

function EmptyPinSlot({ onClick }: { onClick: () => void }) {
    const { t } = useTranslation();

    return (
        <button
            type="button"
            aria-label={t('Fixar livros')}
            onClick={onClick}
            className="flex aspect-[2/3] w-24 items-center justify-center rounded-cover border border-dashed border-muted text-title text-muted hover:border-primary hover:text-link"
        >
            +
        </button>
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
