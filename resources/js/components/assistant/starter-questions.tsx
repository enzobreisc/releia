import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

const STARTER_QUESTIONS = [
    'O que devo ler a seguir?',
    'Qual foi o meu melhor mês de leitura?',
    'Quais autores eu mais li?',
] as const;

export function StarterQuestions({
    isDisabled,
    onChoose,
}: {
    isDisabled: boolean;
    onChoose: (question: string) => void;
}) {
    const { t } = useTranslation();

    return (
        <ul className="flex flex-wrap justify-center gap-2">
            {STARTER_QUESTIONS.map((question) => (
                <li key={question}>
                    <Button
                        variant="secondary"
                        size="sm"
                        disabled={isDisabled}
                        onClick={() => onChoose(t(question))}
                    >
                        {t(question)}
                    </Button>
                </li>
            ))}
        </ul>
    );
}
