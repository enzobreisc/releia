import { useState } from 'react';
import { useTranslation } from '@/hooks/use-translation';
import type { YearGoal } from '@/types';
import { GoalForm } from './goal-form';
import { PaceTile } from './pace-tile';

const FULL_PERCENT = 100;

function goalProgress({ goal, finished }: YearGoal): number | undefined {
    if (goal === null || goal === 0) {
        return undefined;
    }

    return Math.min(FULL_PERCENT, (finished / goal) * FULL_PERCENT);
}

export function GoalTile({
    goal,
    dailyGoal,
}: {
    goal: YearGoal;
    dailyGoal: number | null;
}) {
    const { t, number } = useTranslation();
    const [editing, setEditing] = useState(false);

    return (
        <>
            <PaceTile
                label={t('Meta de :year', { year: goal.year })}
                value={
                    goal.goal === null
                        ? number(goal.finished)
                        : t(':finished de :goal', {
                              finished: number(goal.finished),
                              goal: number(goal.goal),
                          })
                }
                caption={
                    goal.goal === null ? t('definir meta') : t('livros lidos')
                }
                progress={goalProgress(goal)}
                onClick={() => setEditing(true)}
            />
            {editing && (
                <GoalForm
                    current={goal.goal}
                    currentDaily={dailyGoal}
                    onClose={() => setEditing(false)}
                />
            )}
        </>
    );
}
