<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

/** A single amount in reais, such as a target price or the monthly budget. */
class AmountRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ShoppingItemRequest::priceRule(),
        ];
    }

    /** Amount in cents; empty clears it. */
    public function cents(): ?int
    {
        return Money::parseReais($this->validated('amount'));
    }
}
