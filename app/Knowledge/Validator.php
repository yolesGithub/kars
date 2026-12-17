<?php

namespace App\Knowledge;

/**
 * Consistency checking, similar to what a DL reasoner such as HermiT does in Protege,
 * plus integrity checks that are specific to the canteen domain.
 *
 * Error   = the knowledge base is inconsistent (it contradicts itself) or violates an integrity rule.
 * Warning = something is incomplete but does not contradict anything.
 */
class Validator
{
    /** @return list<array{severity: string, category: string, message: string, subjects: string[], evidence: string[]}> */
    public function validate(TripleStore $store): array
    {
        $issues = [];
        $add = function (string $severity, string $category, string $message, array $subjects = [], array $evidence = []) use (&$issues) {
            $issues[] = compact('severity', 'category', 'message', 'subjects', 'evidence');
        };
        $label = fn ($x) => $store->label($x);
        $T = fn (string $iri) => Term::iri($iri);

        // 1. Disjoint classes
        $pairs = [];
        foreach ($store->match(null, $T(Vocab::OWL . 'disjointWith')) as $d) {
            if ($d->s->isIri() && $d->o->isIri()) {
                $pairs[$d->s->value . '|' . $d->o->value] = [$d->s->value, $d->o->value, $d->key()];
            }
        }
        foreach ($pairs as [$a, $b, $axiom]) {
            foreach ($store->instancesOf($a) as $x) {
                if ($store->holds($x, Vocab::TYPE, $b)) {
                    $add('error', 'Disjoint classes',
                        "{$label($x)} is both a {$label($a)} and a {$label($b)}, but these classes are disjoint.",
                        [$x],
                        [Triple::of($x, Vocab::TYPE, $a)->key(), Triple::of($x, Vocab::TYPE, $b)->key(), $axiom]);
                }
            }
        }

        // 2. Disjoint properties (no pair may be in both properties)
        foreach ($store->match(null, $T(Vocab::OWL . 'propertyDisjointWith')) as $d) {
            foreach ($store->match(null, $d->s) as $fact) {
                if ($store->has(new Triple($fact->s, $d->o, $fact->o))) {
                    $add('error', 'Disjoint properties',
                        "{$label($fact->s)} has the same value \"{$label($fact->o)}\" for the disjoint properties {$label($d->s)} and {$label($d->o)}.",
                        [$fact->s->value], [$fact->key(), (new Triple($fact->s, $d->o, $fact->o))->key(), $d->key()]);
                }
            }
        }

        // 3. Functional properties: at most one value
        foreach ($store->match(null, $T(Vocab::TYPE), $T(Vocab::OWL . 'FunctionalProperty')) as $decl) {
            $bySubject = [];
            foreach ($store->match(null, $decl->s) as $fact) {
                $bySubject[$fact->s->key()][$fact->o->key()] = $fact;
            }
            foreach ($bySubject as $facts) {
                if (count($facts) > 1) {
                    $first = array_values($facts)[0];
                    $values = implode(', ', array_map(fn (Triple $f) => '"' . $label($f->o) . '"', $facts));
                    $add('error', 'Functional property',
                        "{$label($first->s)} has several values ($values) for {$label($decl->s)}, which may only have one.",
                        $first->s->isIri() ? [$first->s->value] : [],
                        [...array_map(fn (Triple $f) => $f->key(), array_values($facts)), $decl->key()]);
                }
            }
        }

        // 4. Datatype ranges
        foreach ($store->match(null, $T(Vocab::RANGE)) as $decl) {
            if (! $decl->o->isIri() || ! Datatypes::isKnown($decl->o->value)) {
                continue;
            }
            foreach ($store->match(null, $decl->s) as $fact) {
                if (! $fact->o->isLiteral()) {
                    $add('error', 'Datatype range', "{$label($fact->s)}: {$label($decl->s)} expects a value of type " . Datatypes::name($decl->o->value) . ' but got a resource.', [$fact->s->value], [$fact->key(), $decl->key()]);
                } elseif (! Datatypes::isValid($fact->o, $decl->o->value)) {
                    $add('error', 'Datatype range',
                        "{$label($fact->s)}: \"{$fact->o->value}\" is not a valid " . Datatypes::name($decl->o->value) . " for {$label($decl->s)}.",
                        [$fact->s->value], [$fact->key(), $decl->key()]);
                }
            }
        }

        // 5. Canteen integrity rules
        foreach ($store->instancesOf(Vocab::ns('Item')) as $item) {
            foreach (['ItemID', 'itemPrice', 'stockQuantity'] as $p) {
                if (! $store->object($item, Vocab::ns($p))) {
                    $add('warning', 'Incomplete data', "{$label($item)} has no {$p}.", [$item]);
                }
            }
            $price = $store->object($item, Vocab::ns('itemPrice'));
            if ($price && $price->isNumeric() && $price->number() <= 0) {
                $add('error', 'Integrity', "{$label($item)} has a price of {$price->value}; prices must be positive.", [$item], [Triple::of($item, Vocab::ns('itemPrice'), $price)->key()]);
            }
            $stock = $store->object($item, Vocab::ns('stockQuantity'));
            if ($stock && $stock->isNumeric() && $stock->number() < 0) {
                $add('error', 'Integrity', "{$label($item)} has a negative stock quantity ({$stock->value}).", [$item], [Triple::of($item, Vocab::ns('stockQuantity'), $stock)->key()]);
            }
            if (! $store->subjects(Vocab::ns('offers'), $item)) {
                $add('warning', 'Incomplete data', "{$label($item)} is not offered by any canteen, so nobody can order it.", [$item]);
            }
        }
        foreach ($store->instancesOf(Vocab::ns('Money')) as $wallet) {
            $amount = $store->object($wallet, Vocab::ns('amount'));
            if ($amount && $amount->isNumeric() && $amount->number() < 0) {
                $add('error', 'Integrity', "{$label($wallet)} has a negative balance ({$amount->value}).", [$wallet], [Triple::of($wallet, Vocab::ns('amount'), $amount)->key()]);
            }
        }
        foreach ($store->instancesOf(Vocab::ns('Student')) as $student) {
            if (! $store->object($student, Vocab::ns('hasMoney'))) {
                $add('warning', 'Incomplete data', "{$label($student)} has no wallet, so they cannot order anything.", [$student]);
            }
        }

        return $issues;
    }
}
