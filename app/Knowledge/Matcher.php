<?php

namespace App\Knowledge;

/**
 * Evaluates a rule body (or a query) against a triple store by backtracking search.
 * Triple patterns are joined left to right, builtins run afterwards on the bound variables.
 */
final class Matcher
{
    /** Upper limit of candidate triples examined per query, so a careless query cannot run for minutes. */
    public const MAX_STEPS = 200000;
    /** Upper limit of answers, to keep memory use bounded. */
    public const MAX_RESULTS = 20000;

    /**
     * @return list<array{bindings: array<string, Term>, premises: string[]}>
     *
     * @throws KnowledgeException when the query needs more than MAX_STEPS steps
     */
    public static function solve(array $body, TripleStore $store): array
    {
        $patterns = array_values(array_filter($body, fn ($i) => $i['type'] === 'pattern'));
        $builtins = array_values(array_filter($body, fn ($i) => $i['type'] === 'builtin'));
        $results = [];
        $budget = self::MAX_STEPS;
        self::step($patterns, 0, [], [], $builtins, $store, $results, $budget);

        return $results;
    }

    private static function step(array $patterns, int $i, array $bindings, array $premises, array $builtins, TripleStore $store, array &$results, int &$budget): void
    {
        if ($i === count($patterns)) {
            foreach ($builtins as $b) {
                $bindings = self::builtin($b, $bindings);
                if ($bindings === null) {
                    return;
                }
            }
            if (count($results) >= self::MAX_RESULTS) {
                throw new KnowledgeException('The query has more than ' . number_format(self::MAX_RESULTS) . ' answers. Add more specific patterns, for example a type or a fixed name.');
            }
            $results[] = ['bindings' => $bindings, 'premises' => $premises];

            return;
        }

        $pat = $patterns[$i];
        $s = self::resolve($pat['s'], $bindings);
        $p = self::resolve($pat['p'], $bindings);
        $o = self::resolve($pat['o'], $bindings);
        if (($s && $s->isLiteral()) || ($p && ! $p->isIri())) {
            return;
        }

        foreach ($store->match($s, $p, $o) as $t) {
            if (--$budget < 0) {
                throw new KnowledgeException('The query is too broad: it would examine more than ' . number_format(self::MAX_STEPS) . ' combinations. Add more specific patterns, for example a type or a fixed name.');
            }
            $b = $bindings;
            if (self::bind($pat['s'], $t->s, $b) && self::bind($pat['p'], $t->p, $b) && self::bind($pat['o'], $t->o, $b)) {
                self::step($patterns, $i + 1, $b, [...$premises, $t->key()], $builtins, $store, $results, $budget);
            }
        }
    }

    private static function resolve(Term|array $x, array $bindings): ?Term
    {
        if ($x instanceof Term) {
            return $x;
        }

        return $bindings[$x['var']] ?? null;
    }

    private static function bind(Term|array $x, Term $value, array &$bindings): bool
    {
        if ($x instanceof Term) {
            return $x->equals($value);
        }
        if (isset($bindings[$x['var']])) {
            return $bindings[$x['var']]->equals($value);
        }
        $bindings[$x['var']] = $value;

        return true;
    }

    /** Returns the (possibly extended) bindings, or null when the builtin fails. */
    private static function builtin(array $b, array $bindings): ?array
    {
        $args = [];
        foreach ($b['args'] as $a) {
            $args[] = self::resolve($a, $bindings);
        }
        $name = $b['name'];

        if (in_array($name, ['sum', 'difference', 'product'], true)) {
            if (count($args) !== 3 || ! $args[0] || ! $args[1] || ! $args[0]->isNumeric() || ! $args[1]->isNumeric()) {
                return null;
            }
            $x = $args[0]->number();
            $y = $args[1]->number();
            $r = match ($name) {
                'sum' => $x + $y,
                'difference' => $x - $y,
                'product' => $x * $y,
            };
            $result = Term::literal($r);
            if ($args[2] === null) {
                $bindings[$b['args'][2]['var']] = $result;

                return $bindings;
            }

            return $args[2]->equals($result) ? $bindings : null;
        }

        if (count($args) !== 2 || ! $args[0] || ! $args[1]) {
            return null;
        }
        [$x, $y] = $args;

        $ok = match ($name) {
            'equal' => $x->equals($y),
            'notEqual' => ! $x->equals($y),
            default => $x->isNumeric() && $y->isNumeric() && match ($name) {
                'greaterThan' => $x->number() > $y->number(),
                'lessThan' => $x->number() < $y->number(),
                'greaterThanOrEqual' => $x->number() >= $y->number(),
                'lessThanOrEqual' => $x->number() <= $y->number(),
            },
        };

        return $ok ? $bindings : null;
    }

    /** Fill a head pattern with the bindings of a solution. */
    public static function instantiate(array $pattern, array $bindings): ?Triple
    {
        $s = self::resolve($pattern['s'], $bindings);
        $p = self::resolve($pattern['p'], $bindings);
        $o = self::resolve($pattern['o'], $bindings);
        if (! $s || ! $p || ! $o || $s->isLiteral() || ! $p->isIri()) {
            return null;
        }

        return new Triple($s, $p, $o);
    }
}
