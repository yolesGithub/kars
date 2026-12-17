<?php

namespace App\Knowledge;

/**
 * The result of loading the knowledge base: asserted and inferred triples, the validation report and
 * helpers to browse, query and explain the knowledge.
 */
class KnowledgeGraph
{
    /**
     * @param  Rule[]  $rules
     * @param  array{rounds: int, inferred: int, byRule: array<string,int>}  $stats
     * @param  list<array{severity: string, category: string, message: string, subjects: string[], evidence: string[]}>  $issues
     */
    public function __construct(
        public readonly TripleStore $store,
        public readonly array $rules,
        public readonly array $stats,
        public readonly array $issues,
    ) {}

    public function isConsistent(): bool
    {
        return ! $this->errors();
    }

    public function errors(): array
    {
        return array_values(array_filter($this->issues, fn ($i) => $i['severity'] === 'error'));
    }

    public function warnings(): array
    {
        return array_values(array_filter($this->issues, fn ($i) => $i['severity'] === 'warning'));
    }

    public function label(Term|string $x): string
    {
        return $this->store->label($x);
    }

    public function comment(string $iri): ?string
    {
        return $this->store->object($iri, Vocab::COMMENT)?->value;
    }

    // ---------------------------------------------------------------- schema browsing

    /** @return string[] IRIs of declared classes, sorted by label */
    public function classes(): array
    {
        return $this->sorted(array_filter($this->store->instancesOf(Vocab::OWL . 'Class'), fn ($c) => $c !== Vocab::OWL . 'Thing'));
    }

    /** @return string[] */
    public function objectProperties(): array
    {
        return $this->sorted($this->store->instancesOf(Vocab::OWL . 'ObjectProperty'));
    }

    /** @return string[] */
    public function dataProperties(): array
    {
        return $this->sorted($this->store->instancesOf(Vocab::OWL . 'DatatypeProperty'));
    }

    /** @return string[] named individuals */
    public function individuals(): array
    {
        return $this->sorted($this->store->instancesOf(Vocab::OWL . 'NamedIndividual'));
    }

    /** Direct (asserted) subclasses of a class. */
    public function directSubclasses(string $class): array
    {
        $subs = [];
        foreach ($this->store->match(null, Term::iri(Vocab::SUBCLASS), Term::iri($class)) as $t) {
            if ($t->s->isIri() && ! $this->store->isInferred($t)) {
                $subs[] = $t->s->value;
            }
        }

        return $this->sorted($subs);
    }

    /** Classes that have no asserted superclass. */
    public function rootClasses(): array
    {
        $roots = [];
        foreach ($this->classes() as $c) {
            $hasSuper = false;
            foreach ($this->store->match(Term::iri($c), Term::iri(Vocab::SUBCLASS)) as $t) {
                if ($t->o->isIri() && ! $this->store->isInferred($t)) {
                    $hasSuper = true;
                }
            }
            if (! $hasSuper) {
                $roots[] = $c;
            }
        }

        return $roots;
    }

    /** Individuals whose asserted type is exactly this class. */
    public function directInstances(string $class): array
    {
        $out = [];
        foreach ($this->store->match(null, Term::iri(Vocab::TYPE), Term::iri($class)) as $t) {
            if ($t->s->isIri() && ! $this->store->isInferred($t)) {
                $out[] = $t->s->value;
            }
        }

        return $this->sorted($out);
    }

    /** All instances, including those inferred through subclasses or rules. */
    public function instances(string $class): array
    {
        return $this->sorted(array_filter($this->store->instancesOf($class), fn ($i) => $this->store->holds($i, Vocab::TYPE, Vocab::OWL . 'NamedIndividual')));
    }

    /** Local-name lookup for URLs: "Nasi_Rames" => IRI when it exists in the graph. */
    public function resolveLocal(string $local): ?string
    {
        $iri = Vocab::ns($local);

        return $this->store->match(Term::iri($iri), null, null) || $this->store->match(null, null, Term::iri($iri)) ? $iri : null;
    }

    /** @return array<string, string[]> characteristics of a property, e.g. ['domain' => [...], 'range' => [...]] */
    public function propertyInfo(string $iri): array
    {
        $info = ['domain' => [], 'range' => [], 'inverse' => [], 'characteristics' => []];
        foreach ($this->store->objects($iri, Vocab::DOMAIN) as $t) {
            $info['domain'][] = $t->value;
        }
        foreach ($this->store->objects($iri, Vocab::RANGE) as $t) {
            $info['range'][] = $t->value;
        }
        foreach ($this->store->objects($iri, Vocab::OWL . 'inverseOf') as $t) {
            $info['inverse'][] = $t->value;
        }
        foreach ($this->store->subjects(Vocab::OWL . 'inverseOf', $iri) as $t) {
            $info['inverse'][] = $t->value;
        }
        foreach (['FunctionalProperty', 'SymmetricProperty', 'TransitiveProperty'] as $c) {
            if ($this->store->holds($iri, Vocab::TYPE, Vocab::OWL . $c)) {
                $info['characteristics'][] = strtolower(str_replace('Property', '', $c));
            }
        }
        if ($this->store->object($iri, Vocab::OWL . 'deprecated')?->value === 'true') {
            $info['characteristics'][] = 'deprecated';
        }
        $info['inverse'] = array_values(array_unique($info['inverse']));

        return $info;
    }

    // ---------------------------------------------------------------- individuals

    /**
     * All statements about an individual, grouped for display.
     *
     * @return list<array{triple: Triple, inferred: bool, source: ?string, text: string}>
     */
    public function factsAbout(string $iri): array
    {
        $out = [];
        foreach ($this->store->match(Term::iri($iri)) as $t) {
            $out[] = ['triple' => $t, 'inferred' => $this->store->isInferred($t), 'source' => $this->store->sourceOf($t), 'key' => $t->key()];
        }
        usort($out, fn ($a, $b) => [$a['triple']->p->value === Vocab::TYPE ? 0 : 1, $this->label($a['triple']->p), $this->label($a['triple']->o)]
            <=> [$b['triple']->p->value === Vocab::TYPE ? 0 : 1, $this->label($b['triple']->p), $this->label($b['triple']->o)]);

        return $out;
    }

    /** Statements in which the individual is the object. */
    public function factsPointingTo(string $iri): array
    {
        $out = [];
        foreach ($this->store->match(null, null, Term::iri($iri)) as $t) {
            if ($t->p->value === Vocab::TYPE || $t->p->value === Vocab::SUBCLASS) {
                continue;
            }
            $out[] = ['triple' => $t, 'inferred' => $this->store->isInferred($t), 'key' => $t->key()];
        }

        return $out;
    }

    // ---------------------------------------------------------------- explanations

    /** Human wording for a predicate. */
    public function predicateText(Term $p): string
    {
        return match ($p->value) {
            Vocab::TYPE => 'is a',
            Vocab::SUBCLASS => 'is a subclass of',
            Vocab::SUBPROPERTY => 'is a sub-property of',
            Vocab::DOMAIN => 'has domain',
            Vocab::RANGE => 'has range',
            Vocab::OWL . 'inverseOf' => 'is the inverse of',
            Vocab::OWL . 'disjointWith' => 'is disjoint with',
            Vocab::OWL . 'equivalentClass' => 'is equivalent to',
            Vocab::OWL . 'propertyDisjointWith' => 'is disjoint with',
            default => $this->label($p),
        };
    }

    public function describe(Triple $t): string
    {
        return $this->label($t->s) . ' ' . $this->predicateText($t->p) . ' ' . ($t->o->isLiteral() ? '"' . $t->o->value . '"' : $this->label($t->o));
    }

    /**
     * Derivation tree of a triple.
     *
     * @return array{key: string, text: string, inferred: bool, kind: ?string, name: ?string, description: ?string, source: ?string, children: array}
     */
    public function explain(string $key, int $depth = 0, array $path = []): array
    {
        $t = $this->store->get($key);
        if (! $t) {
            return ['key' => $key, 'text' => $key, 'inferred' => false, 'kind' => null, 'name' => null, 'description' => null, 'source' => null, 'children' => []];
        }
        $j = $this->store->justification($key);
        $node = [
            'key' => $key,
            'text' => $this->describe($t),
            'inferred' => $j !== null,
            'kind' => $j?->kind,
            'name' => $j?->name,
            'description' => $j?->description,
            'source' => $j ? null : $this->store->sourceOf($key),
            'children' => [],
        ];
        if ($j && $depth < 8 && ! in_array($key, $path, true)) {
            foreach ($j->premises as $premise) {
                $node['children'][] = $this->explain($premise, $depth + 1, [...$path, $key]);
            }
        }

        return $node;
    }

    // ---------------------------------------------------------------- queries

    /**
     * Run a query written in the rule-body syntax, e.g. "(?i rdf:type :Drink) (?i :itemPrice ?p) lessThan(?p 15000)".
     *
     * @return array{variables: string[], rows: list<array<string, Term>>}
     */
    public function query(string $text, bool $includeInferred = true): array
    {
        $parser = new RuleParser();
        $body = $parser->parseBody($text);
        $variables = $parser->variablesOf($body);
        $store = $this->store;
        if (! $includeInferred) {
            $store = clone $this->store;
            $store->clearInferred();
        }
        $rows = [];
        $seen = [];
        foreach (Matcher::solve($body, $store) as $solution) {
            $row = array_intersect_key($solution['bindings'], array_flip($variables));
            $k = implode('|', array_map(fn ($v) => ($row[$v] ?? null)?->key(), $variables));
            if (! isset($seen[$k])) {
                $seen[$k] = true;
                $rows[] = $row;
            }
        }

        return ['variables' => $variables, 'rows' => $rows];
    }

    private function sorted(array $iris): array
    {
        $iris = array_values(array_unique($iris));
        usort($iris, fn ($a, $b) => strcasecmp($this->label($a), $this->label($b)));

        return $iris;
    }
}
