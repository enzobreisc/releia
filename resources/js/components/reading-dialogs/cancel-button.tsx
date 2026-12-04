import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

export function CancelButton({
    onClick,
    autoFocus = false,
}: {
    onClick: () => void;
    autoFocus?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <Button variant="secondary" autoFocus={autoFocus} onClick={onClick}>
            {t('Cancelar')}
        </Button>
    );
}
