import { Field, Input, Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function AddItemSearch({
    value,
    error,
    searching,
    onChange,
    onSearch,
}: {
    value: string;
    error: string | null;
    searching: boolean;
    onChange: (value: string) => void;
    onSearch: () => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex items-end gap-2">
            <Field
                label={t('ISBN, título ou link da Amazon')}
                className="flex-1"
                error={error ?? undefined}
            >
                <Input
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    onKeyDown={(event) => {
                        // Enter searches here; it must not submit the item.
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            onSearch();
                        }
                    }}
                    placeholder={t('Cole o link do anúncio ou digite')}
                />
            </Field>
            <Button
                variant="secondary"
                size="sm"
                disabled={searching}
                onClick={onSearch}
            >
                {searching ? t('Buscando…') : t('Buscar')}
            </Button>
        </div>
    );
}
