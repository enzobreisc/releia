<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGoalRequest;
use App\Services\GoalService;
use App\Support\Number;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;

class GoalController extends Controller
{
    public function update(UpdateGoalRequest $request, GoalService $goals): RedirectResponse
    {
        $yearly = $request->integer('yearly_goal');

        $goals->save($yearly, $request->dailyGoal());

        Toast::success(__('Meta salva'), __(':count livros em :year', ['count' => Number::format($yearly), 'year' => now()->year]));

        return back();
    }
}
