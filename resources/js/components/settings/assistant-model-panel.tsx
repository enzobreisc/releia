import { useTranslation } from '@/hooks/use-translation';
import { AssistantAvailabilityNotice } from './assistant-availability-notice';
import type { AssistantModelAvailability } from './types';

export function AssistantModelPanel({
    model,
    availability,
}: {
    model: string;
    availability?: AssistantModelAvailability;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col gap-2">
            <p className="text-caption text-muted">
                {t(
                    'O Assistente usa o modelo :model, que roda no Ollama, no seu computador.',
                    { model },
                )}
            </p>
            <AssistantAvailabilityNotice
                availability={availability}
                model={model}
            />
        </div>
    );
}
