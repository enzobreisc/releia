import { Segmented } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { READ_STATUS } from './constants';

export function StatusChoice({
    value,
    onChange,
}: {
    value: string;
    onChange: (status: string) => void;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-2">
            <span className="section-label">
                {t('Como entra na biblioteca')}
            </span>
            <Segmented
                stretch
                label={t('Como entra na biblioteca')}
                value={value}
                onChange={onChange}
                className="h-13"
                options={[
                    { value: 'want_to_read', label: t('Quero ler') },
                    { value: 'reading', label: t('Lendo') },
                    { value: READ_STATUS, label: t('Já li') },
                ]}
            />
            {value === READ_STATUS && (
                <p className="text-caption text-muted">
                    {t('Entra sem data de término; você ajusta no Mac.')}
                </p>
            )}
        </div>
    );
}
