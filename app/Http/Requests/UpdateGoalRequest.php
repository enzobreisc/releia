<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalRequest extends FormRequest
{
    use ValidatesGoals;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->goalRules(yearlyRequired: true);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->goalMessages();
    }
}
