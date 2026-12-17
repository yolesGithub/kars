<?php

namespace App\Knowledge;

/**
 * In-memory triple store with indexes on subject, predicate and object.
 * Every triple is either asserted (it came from the ontology file or the database)
 * or inferred (it carries a Justification).
 */
class TripleStore
{
    /** @var array<string, Triple> */
    private array $triples = [];
    /** @var array<string, array<string, true>> */
    private array $byS = [];
    private array $byP = [];
    private array $byO = [];
    /** @var array<string, string> where an asserted triple came from */
    private array $source = [];
    /** @var array<string, Justification> */
    private array $just = [];

    public function add(Triple $t, string $source = 'ontology'): bool
    {
        $k = $t->key();
        if (isset($this->triples[$k])) {
            return false;
        }
        $this->insert($t);
        $this->source[$k] = $source;

        return true;
    }

    public function addInferred(Triple $t, Justification $j): bool
    {
        $k = $t->key();
        if (isset($this->triples[$k])) {
            return false;
        }
        $this->insert($t);
        $this->just[$k] = $j;

        return true;
    }

    private function insert(Triple $t): void
    {
        $k = $t->key();
        $this->triples[$k] = $t;
        $this->byS[$t->s->key()][$k] = true;
        $this->byP[$t->p->key()][$k] = true;
        $this->byO[$t->o->key()][$k] = true;
    }

    public function remove(Triple $t): void
    {
        $k = $t->key();
        if (! isset($this->triples[$k])) {
            return;
        }
        unset($this->triples[$k], $this->source[$k], $this->just[$k],
            $this->byS[$t->s->key()][$k], $this->byP[$t->p->key()][$k], $this->byO[$t->o->key()][$k]);
    }

    public function has(Triple $t): bool
    {
        return isset($this->triples[$t->key()]);
    }

    public function get(string $key): ?Triple
    {
        return $this->triples[$key] ?? null;
    }

    /** @return Triple[] */
    public function match(?Term $s = null, ?Term $p = null, ?Term $o = null): array
    {
        if ($s && $p && $o) {
            $t = new Triple($s, $p, $o);

            return $this->has($t) ? [$this->triples[$t->key()]] : [];
        }
        // start from the smallest index
        $candidates = null;
        foreach ([[$s, $this->byS], [$p, $this->byP], [$o, $this->byO]] as [$term, $index]) {
            if ($term === null) {
                continue;
            }
            $set = $index[$term->key()] ?? [];
            if ($candidates === null || count($set) < count($candidates)) {
                $candidates = $set;
            }
        }
        $keys = $candidates === null ? array_keys($this->triples) : array_keys($candidates);
        $out = [];
        foreach ($keys as $k) {
            $t = $this->triples[$k];
            if (($s === null || $t->s->equals($s)) && ($p === null || $t->p->equals($p)) && ($o === null || $t->o->equals($o))) {
                $out[] = $t;
            }
        }

        return $out;
    }

    /** @return Term[] objects of (s, p, ?) */
    public function objects(Term|string $s, string $predicate): array
    {
        $s = is_string($s) ? Term::iri($s) : $s;

        return array_map(fn (Triple $t) => $t->o, $this->match($s, Term::iri($predicate)));
    }

    public function object(Term|string $s, string $predicate): ?Term
    {
        return $this->objects($s, $predicate)[0] ?? null;
    }

    /** @return Term[] subjects of (?, p, o) */
    public function subjects(string $predicate, Term|string $o): array
    {
        $o = is_string($o) ? Term::iri($o) : $o;

        return array_map(fn (Triple $t) => $t->s, $this->match(null, Term::iri($predicate), $o));
    }

    public function holds(string $s, string $p, Term|string $o): bool
    {
        return $this->has(Triple::of($s, $p, $o));
    }

    /** @return string[] IRIs of all types of a resource (asserted and inferred) */
    public function typesOf(Term|string $s): array
    {
        return array_map(fn (Term $t) => $t->value, array_filter($this->objects($s, Vocab::TYPE), fn (Term $t) => $t->isIri()));
    }

    /** @return string[] IRIs of all instances of a class (asserted and inferred) */
    public function instancesOf(string $class): array
    {
        return array_map(fn (Term $t) => $t->value, array_filter($this->subjects(Vocab::TYPE, $class), fn (Term $t) => $t->isIri()));
    }

    public function isInferred(Triple|string $t): bool
    {
        return isset($this->just[is_string($t) ? $t : $t->key()]);
    }

    public function justification(Triple|string $t): ?Justification
    {
        return $this->just[is_string($t) ? $t : $t->key()] ?? null;
    }

    public function sourceOf(Triple|string $t): ?string
    {
        return $this->source[is_string($t) ? $t : $t->key()] ?? null;
    }

    /** @return Triple[] */
    public function all(): array
    {
        return array_values($this->triples);
    }

    /** @return Triple[] */
    public function asserted(): array
    {
        return array_values(array_diff_key($this->triples, $this->just));
    }

    /** @return Triple[] */
    public function inferred(): array
    {
        return array_values(array_intersect_key($this->triples, $this->just));
    }

    public function count(): int
    {
        return count($this->triples);
    }

    public function inferredCount(): int
    {
        return count($this->just);
    }

    /** Drop everything that was inferred so that reasoning can start from the asserted facts. */
    public function clearInferred(): void
    {
        foreach ($this->inferred() as $t) {
            $this->remove($t);
        }
    }

    /** Human-readable label: rdfs:label, otherwise the local name with underscores turned into spaces. */
    public function label(Term|string $x): string
    {
        $term = is_string($x) ? Term::iri($x) : $x;
        if ($term->isLiteral()) {
            return $term->value;
        }
        if ($term->isIri()) {
            $label = $this->object($term, Vocab::LABEL);
            if ($label && $label->isLiteral()) {
                return $label->value;
            }

            return str_replace('_', ' ', Vocab::local($term->value));
        }

        return '_:' . $term->value;
    }
}
