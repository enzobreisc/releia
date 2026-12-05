import { useId } from 'react';
import { AddItemFields } from '@/components/shopping/add-item-fields';
import { AddItemMatchList } from '@/components/shopping/add-item-match-list';
import { AddItemSearch } from '@/components/shopping/add-item-search';
import { Dialog } from '@/components/dialog';
import { Button } from '@/components/form';
import { useAddItemForm } from '@/hooks/use-add-item-form';
import { useTranslation } from '@/hooks/use-translation';
import type { Option } from '@/types';
import type { ShoppingMatches } from '@/types/queue';

export function AddItemDialog({
    stores,
    storeFilter,
    matches,
    onClose,
}: {
    stores: Option[];
    storeFilter: string | null;
    matches?: ShoppingMatches;
    onClose: () => void;
}) {
    const { t } = useTranslation();
    const formId = useId();
    const addItem = useAddItemForm({
        stores,
        storeFilter,
        matches,
        onSaved: onClose,
    });

    return (
        <Dialog
            title={t('Adicionar item')}
            onClose={onClose}
            footer={
                <>
                    <Button variant="secondary" onClick={onClose}>
                        {t('Cancelar')}
                    </Button>
                    <Button
                        type="submit"
                        form={formId}
                        disabled={addItem.form.processing}
                    >
                        {t('Adicionar à lista')}
                    </Button>
                </>
            }
        >
            <form
                id={formId}
                onSubmit={addItem.submit}
                className="flex flex-col gap-4"
            >
                <AddItemSearch
                    value={addItem.search}
                    error={addItem.searchError}
                    searching={addItem.searching}
                    onChange={addItem.changeSearch}
                    onSearch={addItem.lookUp}
                />
                {matches && !addItem.searching && (
                    <AddItemMatchList
                        matches={matches}
                        picked={addItem.picked}
                        onPick={addItem.pick}
                    />
                )}
                <AddItemFields
                    form={addItem.form}
                    stores={stores}
                    priceInput={addItem.priceInput}
                />
            </form>
        </Dialog>
    );
}
