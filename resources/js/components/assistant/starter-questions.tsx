import { Button } from '@/components/form';
import { useTranslation } from '@/hooks/use-translation';

const STARTER_QUESTIONS = [
    'O que devo ler a seguir?',
    'Qual foi o meu melhor mês de leitura?',
    'Quais autores eu mais li?',
] as const;

const BOOK_STARTER_QUESTIONS = [
    'O que eu anotei sobre este livro?',
    'Quanto falta para eu terminar?',
    'Livros parecidos com este',
] as const;

export function StarterQuestions({
    isAboutBook,
    isDisabled,
    onChoose,
}: {
    isAboutBook: boolean;
    isDisabled: boolean;
    onChoose: (question: string) => void;
}) {
    const { t } = useTranslation();
    const questions = isAboutBook ? BOOK_STARTER_QUESTIONS : STARTER_QUESTIONS;

    return (
        <ul className="flex flex-wrap justify-center gap-2">
            {questions.map((question) => (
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
