import { useState } from 'react';
import { cardClass } from '@/components/card';
import { useTranslation } from '@/hooks/use-translation';
import type { YearGoal } from '@/types';
import { GoalForm } from './goal-form';
import { GoalTallies } from './goal-tallies';

export function GoalCard({
    goal,
    dailyGoal,
}: {
    goal: YearGoal;
    dailyGoal: number | null;
}) {
    const { t } = useTranslation();
    const [editing, setEditing] = useState(false);
    const percent = goal.goal
        ? Math.min(100, Math.round((goal.finished / goal.goal) * 100))
        : null;

    return (
        <section
            aria-labelledby="goal-title"
            className={cardClass(
                'flex min-w-0 flex-[1_1_260px] flex-col gap-3 p-4.5',
            )}
        >
            <div className="flex items-baseline justify-between gap-3">
                <h2
                    id="goal-title"
                    className="text-caption font-bold text-muted"
                >
                    {t('Meta de :year', { year: goal.year })}
                </h2>
                <div className="flex items-baseline gap-3">
                    {percent !== null && (
                        <span className="font-mono text-caption text-muted">
                            {percent}%
                        </span>
                    )}
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        onClick={() => setEditing(true)}
                        className="text-caption font-bold text-link hover:underline"
                    >
                        {t('editar')}
                    </button>
                </div>
            </div>
            <p className="flex items-baseline gap-1.5">
                <span className="font-display text-display leading-none font-extrabold">
                    {goal.finished}
                </span>
                {goal.goal !== null && (
                    <span className="text-body font-semibold text-muted">
                        {t('de :count livros', { count: goal.goal })}
                    </span>
                )}
            </p>
            {goal.goal !== null && (
                <GoalTallies goal={goal.goal} finished={goal.finished} />
            )}
            <p className="text-caption font-medium text-muted">
                {t('No ritmo atual: :count livros até dezembro', {
                    count: goal.projected,
                })}
            </p>
            {dailyGoal !== null && (
                <p className="flex items-baseline justify-between gap-3 border-t border-border pt-3 text-caption font-semibold text-secondary">
                    <span>{t('Meta diária')}</span>
                    <span>
                        <strong className="font-extrabold text-text">
                            {t(':pages págs', { pages: dailyGoal })}
                        </strong>{' '}
                        {t('por dia')}
                    </span>
                </p>
            )}
            {editing && (
                <GoalForm
                    current={goal.goal}
                    currentDaily={dailyGoal}
                    onClose={() => setEditing(false)}
                />
            )}
        </section>
    );
}
