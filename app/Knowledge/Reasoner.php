<?php

namespace App\Knowledge;

/**
 * Forward-chaining reasoner. It applies the RDFS/OWL axioms listed below and the
 * user-defined rules until no new triple can be derived (a fixpoint).
 * Every derived triple stores a Justification so the UI can explain it.
 *
 *  rdfs11  subClassOf is transitive            owl:equivalentClass => subClassOf both ways
 *  rdfs9   instances of a class belong to its superclasses
 *  rdfs5   subPropertyOf is transitive         rdfs7  statements propagate to super-properties
 *  rdfs2   rdfs:domain gives the subject a type
 *  rdfs3   rdfs:range gives the object a type
 *  owl:inverseOf, owl:SymmetricProperty, owl:TransitiveProperty
 */
class Reasoner
{
    private const TOP_PROPERTIES = [Vocab::OWL . 'topObjectProperty', Vocab::OWL . 'topDataProperty'];
    private const MAX_ROUNDS = 50;

    /** @param Rule[] $rules */
    public function __construct(private readonly array $rules = []) {}

    /** @return array{rounds: int, inferred: int, byRule: array<string,int>} */
    public function run(TripleStore $store): array
    {
        $store->clearInferred();
        $rounds = 0;
        do {
            $added = $this->axioms($store) + $this->rules($store);
            $rounds++;
        } while ($added > 0 && $rounds < self::MAX_ROUNDS);

        $byRule = [];
        foreach ($store->inferred() as $t) {
            $j = $store->justification($t);
            $byRule[$j->name] = ($byRule[$j->name] ?? 0) + 1;
        }
        arsort($byRule);

        return ['rounds' => $rounds, 'inferred' => $store->inferredCount(), 'byRule' => $byRule];
    }

    private function add(TripleStore $store, Term $s, string $p, Term $o, string $kind, string $name, string $desc, array $premises): int
    {
        if ($s->isLiteral() || $s->equals($o) && $p === Vocab::SUBCLASS) {
            return 0;
        }

        return $store->addInferred(new Triple($s, Term::iri($p), $o), new Justification($kind, $name, $desc, $premises)) ? 1 : 0;
    }

    private function axioms(TripleStore $store): int
    {
        $n = 0;
        $P = fn (string $iri) => Term::iri($iri);
        $label = fn (Term $t) => $store->label($t);

        // owl:equivalentClass => mutual subClassOf
        foreach ($store->match(null, $P(Vocab::OWL . 'equivalentClass')) as $t) {
            if ($t->s->isIri() && $t->o->isIri()) {
                $n += $this->add($store, $t->s, Vocab::SUBCLASS, $t->o, 'owl', 'equivalentClass', $label($t->s) . ' is equivalent to ' . $label($t->o) . ', so it is also a subclass of it', [$t->key()]);
                $n += $this->add($store, $t->o, Vocab::SUBCLASS, $t->s, 'owl', 'equivalentClass', $label($t->o) . ' is equivalent to ' . $label($t->s) . ', so it is also a subclass of it', [$t->key()]);
            }
        }

        // rdfs11: transitive subclass and rdfs5: transitive subproperty
        foreach ([[Vocab::SUBCLASS, 'rdfs11', 'subclass'], [Vocab::SUBPROPERTY, 'rdfs5', 'subproperty']] as [$pred, $name, $word]) {
            foreach ($store->match(null, $P($pred)) as $ab) {
                if (! $ab->o->isIri() || in_array($ab->o->value, self::TOP_PROPERTIES, true)) {
                    continue;
                }
                foreach ($store->match($ab->o, $P($pred)) as $bc) {
                    if ($bc->o->isIri() && ! in_array($bc->o->value, self::TOP_PROPERTIES, true)) {
                        $n += $this->add($store, $ab->s, $pred, $bc->o, 'rdfs', $name,
                            "{$label($ab->s)} is a $word of {$label($ab->o)}, which is a $word of {$label($bc->o)}", [$ab->key(), $bc->key()]);
                    }
                }
            }
        }

        // rdfs9: type propagation along subClassOf
        foreach ($store->match(null, $P(Vocab::TYPE)) as $typ) {
            if (! $typ->o->isIri()) {
                continue;
            }
            foreach ($store->match($typ->o, $P(Vocab::SUBCLASS)) as $sub) {
                if ($sub->o->isIri()) {
                    $n += $this->add($store, $typ->s, Vocab::TYPE, $sub->o, 'rdfs', 'rdfs9',
                        "{$label($typ->s)} is a {$label($typ->o)}, and every {$label($typ->o)} is a {$label($sub->o)}", [$typ->key(), $sub->key()]);
                }
            }
        }

        // rdfs7: statements propagate to super-properties
        foreach ($store->match(null, $P(Vocab::SUBPROPERTY)) as $sp) {
            if (! $sp->o->isIri() || in_array($sp->o->value, self::TOP_PROPERTIES, true)) {
                continue;
            }
            foreach ($store->match(null, $sp->s) as $fact) {
                $n += $this->add($store, $fact->s, $sp->o->value, $fact->o, 'rdfs', 'rdfs7',
                    "{$label($sp->s)} is a sub-property of {$label($sp->o)}, so the same statement holds for {$label($sp->o)}", [$fact->key(), $sp->key()]);
            }
        }

        // rdfs2 / rdfs3: domain and range
        foreach ([[Vocab::DOMAIN, 'rdfs2', 'subject'], [Vocab::RANGE, 'rdfs3', 'object']] as [$pred, $name, $side]) {
            foreach ($store->match(null, $P($pred)) as $decl) {
                if (! $decl->o->isIri() || str_starts_with($decl->o->value, Vocab::XSD)) {
                    continue;
                }
                foreach ($store->match(null, $decl->s) as $fact) {
                    $target = $side === 'subject' ? $fact->s : $fact->o;
                    if ($target->isLiteral()) {
                        continue;
                    }
                    $n += $this->add($store, $target, Vocab::TYPE, $decl->o, 'rdfs', $name,
                        "{$label($decl->s)} has " . ($side === 'subject' ? 'domain' : 'range') . " {$label($decl->o)}, so the $side of the statement is a {$label($decl->o)}", [$fact->key(), $decl->key()]);
                }
            }
        }

        // owl:inverseOf
        foreach ($store->match(null, $P(Vocab::OWL . 'inverseOf')) as $inv) {
            foreach ([[$inv->s, $inv->o], [$inv->o, $inv->s]] as [$p, $q]) {
                foreach ($store->match(null, $p) as $fact) {
                    if ($fact->o->isResource() && $q->isIri()) {
                        $n += $this->add($store, $fact->o, $q->value, $fact->s, 'owl', 'inverseOf',
                            "{$label($q)} is the inverse of {$label($p)}", [$fact->key(), $inv->key()]);
                    }
                }
            }
        }

        // owl:SymmetricProperty and owl:TransitiveProperty
        foreach ($store->match(null, $P(Vocab::TYPE), $P(Vocab::OWL . 'SymmetricProperty')) as $decl) {
            foreach ($store->match(null, $decl->s) as $fact) {
                if ($fact->o->isResource()) {
                    $n += $this->add($store, $fact->o, $decl->s->value, $fact->s, 'owl', 'symmetric', "{$label($decl->s)} is symmetric", [$fact->key(), $decl->key()]);
                }
            }
        }
        foreach ($store->match(null, $P(Vocab::TYPE), $P(Vocab::OWL . 'TransitiveProperty')) as $decl) {
            foreach ($store->match(null, $decl->s) as $xy) {
                foreach ($store->match($xy->o, $decl->s) as $yz) {
                    $n += $this->add($store, $xy->s, $decl->s->value, $yz->o, 'owl', 'transitive', "{$label($decl->s)} is transitive", [$xy->key(), $yz->key(), $decl->key()]);
                }
            }
        }

        return $n;
    }

    private function rules(TripleStore $store): int
    {
        $n = 0;
        foreach ($this->rules as $rule) {
            foreach (Matcher::solve($rule->body, $store) as $solution) {
                foreach ($rule->head as $pattern) {
                    $t = Matcher::instantiate($pattern, $solution['bindings']);
                    if ($t && ! $store->has($t)) {
                        $desc = $rule->comment !== '' ? $rule->comment : $rule->name;
                        $n += $store->addInferred($t, new Justification('rule', $rule->name, $desc, $solution['premises'])) ? 1 : 0;
                    }
                }
            }
        }

        return $n;
    }
}
