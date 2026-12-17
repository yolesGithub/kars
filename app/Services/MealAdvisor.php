<?php

namespace App\Services;

use App\Knowledge\Vocab;

/**
 * Suggests meals (one food plus one drink) for a student within a budget.
 * Which items are allowed comes from the knowledge base (rules: Available, CanOrder),
 * the advisor only searches the combinations.
 */
class MealAdvisor
{
    public function __construct(private readonly Canteen $canteen) {}

    /**
     * @return array{budget: int, balance: int, meals: list<array>, singles: list<array>, blocked: list<array>}
     */
    public function advise(string $studentIri, ?int $budget = null): array
    {
        $balance = $this->canteen->balance($studentIri);
        $budget = $budget !== null ? max(0, $budget) : $balance;

        $menu = $this->canteen->menu($studentIri);
        // An item is allowed when the rules derived "available"; the budget is checked per combination.
        $allowed = array_values(array_filter($menu, fn ($i) => in_array($i['status'], ['available', 'low'], true) && $i['price'] !== null));
        $foods = array_values(array_filter($allowed, fn ($i) => $i['kind'] === 'Food'));
        $drinks = array_values(array_filter($allowed, fn ($i) => $i['kind'] === 'Drink'));

        $meals = [];
        foreach ($foods as $f) {
            foreach ($drinks as $d) {
                $total = $f['price'] + $d['price'];
                if ($total <= $budget) {
                    $notes = [];
                    foreach ([$f, $d] as $x) {
                        if ($x['status'] === 'low') {
                            $notes[] = "Only {$x['stock']} {$x['name']} left";
                        }
                        if ($x['popular']) {
                            $notes[] = "{$x['name']} is popular";
                        }
                    }
                    $meals[] = ['food' => $f, 'drink' => $d, 'total' => $total, 'left' => $budget - $total, 'notes' => $notes, 'tags' => []];
                }
            }
        }
        usort($meals, fn ($a, $b) => [$a['total'], $a['food']['name']] <=> [$b['total'], $b['food']['name']]);
        if ($meals) {
            $meals[0]['tags'][] = 'Cheapest';
            $meals[array_key_last($meals)]['tags'][] = 'Best use of your budget';
        }

        $singles = array_values(array_filter($allowed, fn ($i) => $i['price'] <= $budget));
        $blocked = [];
        foreach ($menu as $i) {
            if (! in_array($i, $allowed, true) || $i['price'] > $budget) {
                $why = [];
                if (! in_array($i['status'], ['available', 'low'], true)) {
                    $why[] = "{$i['name']} is sold out.";
                }
                if ($i['price'] !== null && $i['price'] > $budget) {
                    $why[] = "{$i['name']} costs " . Canteen::idr($i['price']) . ', which is ' . Canteen::idr($i['price'] - $budget) . ' over the budget.';
                }
                $blocked[] = ['item' => $i, 'reasons' => $why];
            }
        }

        return compact('budget', 'balance', 'meals', 'singles', 'blocked');
    }
}
