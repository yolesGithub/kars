<?php

namespace App\Services;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\KnowledgeGraph;
use App\Knowledge\Term;
use App\Knowledge\Vocab;

/**
 * Canteen-specific view on the knowledge graph. Everything here is read from the (inferred) knowledge,
 * for example "available", "low stock" and "can order" come from the rules, not from PHP code.
 */
class Canteen
{
    public function __construct(private readonly KnowledgeBase $kb) {}

    public function graph(): KnowledgeGraph
    {
        return $this->kb->graph();
    }

    public function kb(): KnowledgeBase
    {
        return $this->kb;
    }

    private function intValue(string $iri, string $property): ?int
    {
        $v = $this->graph()->store->object($iri, Vocab::ns($property));

        return $v && $v->isNumeric() ? (int) $v->number() : null;
    }

    /** Menu items with price, stock, status and what the given student may do with them. */
    public function menu(?string $studentIri = null): array
    {
        $g = $this->graph();
        $items = [];
        foreach ($g->instances(Vocab::ns('Item')) as $iri) {
            $types = $g->store->typesOf($iri);
            $has = fn (string $c) => in_array(Vocab::ns($c), $types, true);
            $status = $has('SoldOutItem') ? 'sold_out' : ($has('LowStockItem') ? 'low' : ($has('AvailableItem') ? 'available' : 'unknown'));

            // The most specific asserted class below Food / Drink is the category (e.g. Noodle dish).
            $category = null;
            foreach ($g->store->match(Term::iri($iri), Term::iri(Vocab::TYPE)) as $t) {
                if (! $g->store->isInferred($t) && $t->o->isIri() && ! str_starts_with($t->o->value, Vocab::OWL)) {
                    $category = $t->o->value;
                }
            }

            $item = [
                'iri' => $iri,
                'local' => Vocab::local($iri),
                'name' => $g->label($iri),
                'id' => $g->store->object($iri, Vocab::ns('ItemID'))?->value,
                'price' => $this->intValue($iri, 'itemPrice'),
                'stock' => $this->intValue($iri, 'stockQuantity'),
                'kind' => $has('Drink') ? 'Drink' : ($has('Food') ? 'Food' : 'Item'),
                'category' => $category ? $g->label($category) : null,
                'status' => $status,
                'popular' => $has('PopularItem'),
                'canOrder' => null,
                'reasons' => [],
            ];
            if ($studentIri) {
                $item['canOrder'] = $g->store->holds($studentIri, Vocab::ns('canOrder'), $iri);
                $item['reasons'] = $item['canOrder'] ? [] : $this->whyNot($studentIri, $iri);
            }
            $items[] = $item;
        }
        usort($items, fn ($a, $b) => [$a['kind'] === 'Food' ? 0 : 1, $a['name']] <=> [$b['kind'] === 'Food' ? 0 : 1, $b['name']]);

        return $items;
    }

    public function item(string $iri): ?array
    {
        foreach ($this->menu() as $item) {
            if ($item['iri'] === $iri) {
                return $item;
            }
        }

        return null;
    }

    /** Why the rules did not derive "student canOrder item". */
    public function whyNot(string $studentIri, string $itemIri): array
    {
        $g = $this->graph();
        $reasons = [];
        $name = $g->label($itemIri);
        if (! $g->store->holds($itemIri, Vocab::TYPE, Vocab::ns('AvailableItem'))) {
            $reasons[] = "$name is sold out (stock quantity is " . ($this->intValue($itemIri, 'stockQuantity') ?? 0) . ').';
        }
        if (! $g->store->holds($studentIri, Vocab::ns('canAfford'), $itemIri)) {
            $balance = $this->balance($studentIri);
            $price = $this->intValue($itemIri, 'itemPrice') ?? 0;
            $reasons[] = "$name costs " . self::idr($price) . ' but the wallet only holds ' . self::idr($balance) . ' (' . self::idr($price - $balance) . ' short).';
        }

        return $reasons;
    }

    public function walletOf(string $personIri): ?string
    {
        $w = $this->graph()->store->object($personIri, Vocab::ns('hasMoney'));

        return $w?->isIri() ? $w->value : null;
    }

    public function balance(string $personIri): int
    {
        $wallet = $this->walletOf($personIri);

        return $wallet ? ($this->intValue($wallet, 'amount') ?? 0) : 0;
    }

    /** @return list<array{iri: string, local: string, name: string, id: ?string, balance: int, wallet: ?string, ordered: int}> */
    public function students(): array
    {
        $g = $this->graph();
        $out = [];
        foreach ($g->instances(Vocab::ns('Student')) as $iri) {
            $out[] = [
                'iri' => $iri,
                'local' => Vocab::local($iri),
                'name' => $g->label($iri),
                'id' => $g->store->object($iri, Vocab::ns('StudentID'))?->value,
                'balance' => $this->balance($iri),
                'wallet' => $this->walletOf($iri),
                'active' => $g->store->holds($iri, Vocab::TYPE, Vocab::ns('ActiveCustomer')),
                'ordered' => count($g->store->objects($iri, Vocab::ns('orders'))),
            ];
        }

        return $out;
    }

    public function staff(): array
    {
        $g = $this->graph();
        $out = [];
        foreach ($g->instances(Vocab::ns('Staff')) as $iri) {
            $out[] = [
                'iri' => $iri,
                'local' => Vocab::local($iri),
                'name' => $g->label($iri),
                'id' => $g->store->object($iri, Vocab::ns('StaffID'))?->value,
            ];
        }

        return $out;
    }

    /** The student who is ordering: the one stored in the session, otherwise the first student in the ontology. */
    public function currentStudent(): ?array
    {
        $students = $this->students();
        $current = null;
        foreach ($students as $s) {
            if ($s['local'] === session('student')) {
                $current = $s;
            }
        }
        $current ??= $students[0] ?? null;
        if ($current && session('student') !== $current['local']) {
            session(['student' => $current['local']]);
        }

        return $current;
    }

    public function student(string $local): ?array
    {
        foreach ($this->students() as $s) {
            if ($s['local'] === $local) {
                return $s;
            }
        }

        return null;
    }

    public static function idr(int|float $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }
}
