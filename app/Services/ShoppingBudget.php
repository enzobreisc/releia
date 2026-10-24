<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\ShoppingItem;
use Carbon\CarbonInterface;

/**
 * Monthly book budget: what was paid this month and which items still fit in
 * what is left, cheapest first.
 */
class ShoppingBudget
{
    private const SETTING = 'monthly_book_budget_cents';

    public static function monthly(): ?int
    {
        $cents = Setting::get(self::SETTING);

        return is_int($cents) && $cents > 0 ? $cents : null;
    }

    public static function setMonthly(?int $cents): void
    {
        Setting::put(self::SETTING, $cents);
    }

    /**
     * Null without a budget.
     *
     * @return array{budget: int, spent: int, remaining: int, affordable_ids: list<int>}|null
     */
    public function summary(CarbonInterface $today): ?array
    {
        $budget = self::monthly();

        if ($budget === null) {
            return null;
        }

        $spent = (int) ShoppingItem::query()
            ->where('bought_at', '>=', $today->copy()->startOfMonth())
            ->where('bought_at', '<', $today->copy()->startOfMonth()->addMonth())
            ->sum('paid_price_cents');

        $remaining = max(0, $budget - $spent);

        return [
            'budget' => $budget,
            'spent' => $spent,
            'remaining' => $remaining,
            'affordable_ids' => $this->affordable($remaining),
        ];
    }

    /**
     * Pending items that fit in the amount together, picking the cheapest first.
     *
     * @return list<int>
     */
    private function affordable(int $remaining): array
    {
        $ids = [];

        $items = ShoppingItem::query()
            ->whereNull('bought_at')
            ->whereNotNull('estimated_price_cents')
            ->orderBy('estimated_price_cents')
            ->get(['id', 'estimated_price_cents']);

        foreach ($items as $item) {
            if ($item->estimated_price_cents > $remaining) {
                break;
            }

            $remaining -= $item->estimated_price_cents;
            $ids[] = $item->id;
        }

        return $ids;
    }
}
