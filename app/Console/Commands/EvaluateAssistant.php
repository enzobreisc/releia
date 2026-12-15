<?php

namespace App\Console\Commands;

use App\Services\Ai\Chat\ChatAgent;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\Evaluation\AssistantEvaluator;
use App\Services\Ai\Chat\Evaluation\EvaluationCase;
use App\Services\Ai\Chat\Evaluation\EvaluationCases;
use App\Services\Ai\Chat\Evaluation\EvaluationDatabase;
use App\Services\Ai\Chat\Evaluation\EvaluationResult;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('releia:evaluate-assistant {--model= : Modelo do Ollama (padrão: o configurado)} {--filter= : Só as perguntas que contêm este texto} {--database= : Banco SQLite a copiar no lugar da biblioteca de demonstração; só ferramentas e tempo são medidos}')]
#[Description('Roda perguntas fixas no assistente sobre a biblioteca de demonstração e mede ferramentas, respostas e tempo')]
class EvaluateAssistant extends Command
{
    public function handle(EvaluationDatabase $database): int
    {
        $model = $this->option('model');

        if (is_string($model) && $model !== '') {
            config(['services.ollama.chat_model' => $model]);
        }

        $cases = $this->selectedCases();

        if ($cases === []) {
            $this->warn('Nenhuma pergunta corresponde ao filtro.');

            return self::FAILURE;
        }

        $this->info('Modelo: '.config()->string('services.ollama.chat_model'));

        $source = $this->option('database');

        if (is_string($source) && ! is_file($source)) {
            $this->warn('Banco não encontrado.');

            return self::FAILURE;
        }

        $results = $database->using(fn (): array => $this->evaluate($cases), is_string($source) ? $source : null);

        $this->summarise($results, hasKnownAnswers: ! is_string($source));

        return self::SUCCESS;
    }

    /** @return list<EvaluationCase> */
    private function selectedCases(): array
    {
        $filter = $this->option('filter');
        $cases = EvaluationCases::all();

        if (! is_string($filter) || $filter === '') {
            return $cases;
        }

        return array_values(array_filter($cases, fn (EvaluationCase $case): bool => mb_stripos($case->question, $filter) !== false));
    }

    /**
     * @param  list<EvaluationCase>  $cases
     * @return list<EvaluationResult>
     */
    private function evaluate(array $cases): array
    {
        $evaluator = new AssistantEvaluator(new ChatAgent(
            app(ChatModel::class),
            app(ToolRegistry::class),
            app(ConversationWindow::class),
        ));

        return array_map(fn (EvaluationCase $case): EvaluationResult => $evaluator->evaluate($case), $cases);
    }

    /** @param list<EvaluationResult> $results */
    private function summarise(array $results, bool $hasKnownAnswers): void
    {
        $this->table(
            ['pergunta', 'resultado', 'ferramentas', 'ferramenta', 'resposta', 's'],
            array_map(fn (EvaluationResult $result): array => [
                mb_strimwidth($result->case->question, 0, 48, '…'),
                $result->outcome->value,
                implode(', ', $result->toolsUsed),
                $result->isToolChoiceRight() ? 'ok' : 'ERRADA',
                $hasKnownAnswers ? ($result->isAnswerRight() ? 'ok' : 'ERRADA') : '-',
                $result->seconds,
            ], $results),
        );

        if ($this->output->isVerbose()) {
            array_map(fn (EvaluationResult $result) => $this->line("{$result->case->question}\n  → {$result->answer}"), $results);
        }

        $total = count($results);
        $toolChoices = count(array_filter($results, fn (EvaluationResult $result): bool => $result->isToolChoiceRight()));
        $seconds = array_sum(array_map(fn (EvaluationResult $result): float => $result->seconds, $results)) / $total;

        if ($hasKnownAnswers) {
            $passing = count(array_filter($results, fn (EvaluationResult $result): bool => $result->isPassing()));
            $this->line(sprintf('%d/%d passaram.', $passing, $total));
        }

        $this->line(sprintf('Ferramenta certa em %d/%d; %.1f s em média.', $toolChoices, $total, $seconds));
    }
}
