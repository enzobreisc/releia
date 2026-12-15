import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import type { UnavailableAvailability } from '@/lib/assistant';
import { NoticeBox } from './notice-box';

export function ModelNotice({
    availability,
    model,
    isChecking,
    onCheckAgain,
}: {
    availability: UnavailableAvailability;
    model: string;
    isChecking: boolean;
    onCheckAgain: () => void;
}) {
    const { t } = useTranslation();

    if (availability === 'server_unreachable') {
        return (
            <NoticeBox isWarning>
                <p className="text-body font-extrabold text-warn">
                    {t('O modelo local não está respondendo')}
                </p>
                <p className="text-body text-secondary">
                    {t(
                        'O assistente roda no Ollama, no seu computador. Abra o Ollama e tente de novo.',
                    )}
                </p>
                <Button
                    variant="secondary"
                    size="sm"
                    className="self-start"
                    disabled={isChecking}
                    onClick={onCheckAgain}
                >
                    {t('Tentar de novo')}
                </Button>
            </NoticeBox>
        );
    }

    return (
        <NoticeBox isWarning>
            <p className="text-body font-extrabold text-warn">
                {t('Modelo não instalado')}
            </p>
            <p className="text-body text-secondary">
                {t(
                    'O Ollama está ativo, mas falta o modelo do assistente. Rode no Terminal:',
                )}
            </p>
            <code className="rounded-sm bg-bg px-3 py-2 font-mono text-caption text-link inset-ring inset-ring-border">
                {`ollama pull ${model}`}
            </code>
        </NoticeBox>
    );
}
