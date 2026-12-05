import type { FormEvent, RefObject } from 'react';
import { AmazonCoverField } from '@/components/amazon-cover-field';
import { cardClass } from '@/components/card';
import { Button } from '@/components/form';
import { SectionTitle } from '@/components/page-header';
import type { BookFormHandle } from '@/components/add-book/book-form';
import { BookSummary } from '@/components/add-book/book-summary';
import { MoreFieldsSection } from '@/components/add-book/more-fields';
import { PagesGenreFields } from '@/components/add-book/pages-genre-fields';
import { ReadingStatusField } from '@/components/add-book/reading-status-field';
import { TitleAuthorFields } from '@/components/add-book/title-author-fields';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

type ConfirmPanelProps = {
    panelRef: RefObject<HTMLFormElement | null>;
    form: BookFormHandle;
    statuses: Option[];
    genres: string[];
    showMore: boolean;
    onToggleMore: () => void;
    onCancel: () => void;
    onSubmit: (event: FormEvent) => void;
};

export function ConfirmPanel({
    panelRef,
    form,
    statuses,
    genres,
    showMore,
    onToggleMore,
    onCancel,
    onSubmit,
}: ConfirmPanelProps) {
    const { t } = useTranslation();

    return (
        <form
            ref={panelRef}
            aria-label={t('Confirmar livro')}
            onSubmit={onSubmit}
            className={cardClass(
                'flex min-w-0 flex-[2_1_340px] flex-col gap-4.5 rounded-md p-6 md:ml-auto md:max-w-2/5',
            )}
        >
            <SectionTitle>{t('Confirmar livro')}</SectionTitle>
            <BookSummary
                coverUrl={form.data.cover_url || null}
                title={form.data.title}
                authors={form.data.authors}
            />
            <TitleAuthorFields form={form} />
            <AmazonCoverField
                onFound={(coverUrl) => form.setData('cover_url', coverUrl)}
            />
            <PagesGenreFields form={form} genres={genres} />
            <MoreFieldsSection
                form={form}
                expanded={showMore}
                onToggle={onToggleMore}
            />
            <ReadingStatusField form={form} statuses={statuses} />

            <div className="flex justify-end gap-2.5">
                <Button variant="secondary" onClick={onCancel}>
                    {t('Cancelar')}
                </Button>
                <Button type="submit" disabled={form.processing}>
                    {form.processing ? t('Salvando…') : t('Adicionar livro')}
                </Button>
            </div>
            <span className="text-caption font-medium text-muted">
                {t('Tudo pode ser editado depois, na página do livro.')}
            </span>
        </form>
    );
}
