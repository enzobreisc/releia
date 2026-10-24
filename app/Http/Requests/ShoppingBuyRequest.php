<?php

namespace App\Http\Requests;

use App\Services\ShoppingService;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class ShoppingBuyRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'queue' => ['nullable', 'boolean'],
            'paid_price' => ShoppingItemRequest::priceRule(),
        ];
    }

    /** Whether to queue the book; without an answer, the saved preference. */
    public function addToQueue(): bool
    {
        return $this->has('queue') ? $this->boolean('queue') : ShoppingService::queueOnBuy();
    }

    /** Price paid in cents; empty means the estimated price. */
    public function paidCents(): ?int
    {
        return Money::parseReais($this->validated('paid_price'));
    }
}
