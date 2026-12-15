import { useTranslation } from '@/hooks/use-translation';
import type { AssistantModelAvailability } from './types';

export function AssistantAvailabilityNotice({
    availability,
    model,
}: {
    availability?: AssistantModelAvailability;
    model: string;
}) {
    const { t } = useTranslation();

    if (availability === 'model_missing') {
        return (
            <p role="status" className="text-caption font-semibold text-danger">
                {t('O modelo :model não está instalado. Rode no terminal:', {
                    model,
                })}{' '}
                <code className="rounded-xs bg-surface px-1.5 py-0.5 font-mono select-all">
                    {`ollama pull ${model}`}
                </code>
            </p>
        );
    }

    if (availability === 'server_unreachable') {
        return (
            <p role="status" className="text-caption font-semibold text-danger">
                {t(
                    'Não consegui falar com o Ollama. Abra o Ollama e tente de novo.',
                )}
            </p>
        );
    }

    return null;
}
