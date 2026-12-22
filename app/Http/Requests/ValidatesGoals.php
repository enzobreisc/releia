<?php

namespace App\Http\Requests;

use App\Support\InputLimits;

trait ValidatesGoals
{
    /**
     * @return array<string, list<string>>
     */
    protected function goalRules(bool $yearlyRequired): array
    {
        return [
            'yearly_goal' => [
                $yearlyRequired ? 'required' : 'nullable',
                'integer',
                'between:'.InputLimits::YEARLY_GOAL_MIN.','.InputLimits::YEARLY_GOAL_MAX,
            ],
            'daily_goal' => [
                'nullable',
                'integer',
                'between:'.InputLimits::DAILY_GOAL_MIN.','.InputLimits::DAILY_GOAL_MAX,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function goalMessages(): array
    {
        return [
            'yearly_goal.between' => __('A meta vai de 1 a 999 livros.'),
            'daily_goal.between' => __('A meta diária vai de 1 a 2000 páginas.'),
        ];
    }

    public function yearlyGoal(): ?int
    {
        return $this->nullableGoal('yearly_goal');
    }

    public function dailyGoal(): ?int
    {
        return $this->nullableGoal('daily_goal');
    }

    private function nullableGoal(string $field): ?int
    {
        return $this->filled($field) ? $this->integer($field) : null;
    }
}
