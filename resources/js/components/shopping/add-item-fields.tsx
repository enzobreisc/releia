import type { RefObject } from 'react';
import { Field, Input, Segmented } from '@/components/form';
import type { AddItemForm } from '@/hooks/use-add-item-form';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';

export function AddItemFields({
    form,
    stores,
    priceInput,
}: {
    form: AddItemForm;
    stores: Option[];
    priceInput: RefObject<HTMLInputElement | null>;
}) {
    const { t } = useTranslation();

    return (
        <div className="grid gap-x-3 gap-y-3.5 sm:grid-cols-2">
            <Field
                label={t('Título')}
                className="sm:col-span-2"
                error={form.errors.title}
            >
                <Input
                    name="title"
                    value={form.data.title}
                    onChange={(event) => {
                        form.setData('title', event.target.value);
                        form.clearErrors('title');
                    }}
                    placeholder={t('Título do livro')}
                />
            </Field>
            <Field label={t('Autor')} error={form.errors.author}>
                <Input
                    value={form.data.author}
                    onChange={(event) =>
                        form.setData('author', event.target.value)
                    }
                />
            </Field>
            <Field label={t('ISBN (opcional)')} error={form.errors.isbn}>
                <Input
                    value={form.data.isbn}
                    onChange={(event) =>
                        form.setData('isbn', event.target.value)
                    }
                    inputMode="numeric"
                    className="font-mono"
                />
            </Field>
            <Field
                label={t('Link (opcional)')}
                className="sm:col-span-2"
                hint={t('Sem link, o app abre a busca na Amazon pelo ISBN.')}
                error={form.errors.url}
            >
                <Input
                    value={form.data.url}
                    onChange={(event) =>
                        form.setData('url', event.target.value)
                    }
                    inputMode="url"
                />
            </Field>
            <fieldset className="flex min-w-0 flex-col gap-2 sm:col-span-2">
                <legend className="pb-1.5 text-caption font-bold text-muted">
                    {t('Onde comprar')}
                </legend>
                <Segmented
                    stretch
                    options={stores.map(({ value, label }) => ({
                        value,
                        label,
                    }))}
                    value={form.data.store_type}
                    onChange={(value) => form.setData('store_type', value)}
                />
                {form.errors.store_type && (
                    <span className="text-caption font-semibold text-danger">
                        {form.errors.store_type}
                    </span>
                )}
            </fieldset>
            <Field
                label={t('Preço no anúncio (R$)')}
                error={form.errors.estimated_price}
            >
                <Input
                    ref={priceInput}
                    value={form.data.estimated_price}
                    onChange={(event) =>
                        form.setData('estimated_price', event.target.value)
                    }
                    placeholder={t('34,90')}
                    inputMode="decimal"
                    className="font-mono"
                />
            </Field>
        </div>
    );
}
