import { cardClass } from '@/components/card';
import { useTranslation } from '@/hooks/use-translation';

export function EmptyQueue() {
    const { t } = useTranslation();

    return (
        <p className={cardClass('p-5 text-body text-muted')}>
            {t(
                'A fila está vazia. Adicione livros com o botão "+ fila" na biblioteca.',
            )}
        </p>
    );
}
