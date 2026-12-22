import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';
import { isContinuable, type FailedOutcome } from '@/lib/assistant';
import { NoticeBox } from './notice-box';

type Translate = ReturnType<typeof useTranslation>['t'];

function failureCopy(
    outcome: FailedOutcome,
    t: Translate,
): { title: string; body: string } {
    switch (outcome) {
        case 'timed_out':
            return {
                title: t('A resposta demorou demais'),
                body: t(
                    'O modelo não terminou a tempo. Repita a pergunta ou reformule.',
                ),
            };
        case 'no_answer':
            return {
                title: t('Não consegui montar uma resposta'),
                body: t('Reformule a pergunta com mais detalhes.'),
            };
        case 'request_failed':
            return {
                title: t('O modelo local falhou ao responder'),
                body: t(
                    'O Ollama está ativo, mas recusou ou não conseguiu gerar esta resposta. O motivo foi registrado no log do app.',
                ),
            };
        case 'error':
            return {
                title: t('Não consegui consultar isso'),
                body: t(
                    'Uma das consultas falhou. Nada foi gravado. Você pode repetir a pergunta ou reformular.',
                ),
            };
    }
}

export function TurnFailureNotice({
    outcome,
    isDisabled,
    onRetry,
    onContinue,
}: {
    outcome: FailedOutcome;
    isDisabled: boolean;
    onRetry: () => void;
    onContinue: () => void;
}) {
    const { t } = useTranslation();
    const copy = failureCopy(outcome, t);

    return (
        <NoticeBox>
            <p className="text-body font-extrabold">{copy.title}</p>
            <p className="text-body text-secondary">{copy.body}</p>
            <div className="flex flex-wrap gap-2">
                {isContinuable(outcome) && (
                    <Button
                        size="sm"
                        disabled={isDisabled}
                        onClick={onContinue}
                    >
                        {t('Continuar de onde parou')}
                    </Button>
                )}
                <Button
                    variant="secondary"
                    size="sm"
                    disabled={isDisabled}
                    onClick={onRetry}
                >
                    {t('Repetir a pergunta')}
                </Button>
            </div>
        </NoticeBox>
    );
}
