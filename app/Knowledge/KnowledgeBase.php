<?php

namespace App\Knowledge;

/**
 * Loads the ontology and the rules, adds the run-time state, runs the reasoner and the validator.
 * The result is cached for the lifetime of the object (one web request) until refresh() is called.
 */
class KnowledgeBase
{
    private ?KnowledgeGraph $graph = null;
    /** @var Rule[]|null */
    private ?array $rules = null;

    public function __construct(
        private readonly string $ontologyPath,
        private readonly string $rulesPath,
        private readonly ?StateOverlay $overlay = null,
    ) {}

    public function graph(): KnowledgeGraph
    {
        return $this->graph ??= $this->build();
    }

    /** Forget the cached graph, e.g. after an order changed the stock. */
    public function refresh(): void
    {
        $this->graph = null;
    }

    /** @return Rule[] */
    public function rules(): array
    {
        return $this->rules ??= (new RuleParser())->parseRules((string) file_get_contents($this->rulesPath));
    }

    public function rulesText(): string
    {
        return (string) file_get_contents($this->rulesPath);
    }

    public function ontologyPath(): string
    {
        return $this->ontologyPath;
    }

    /** The asserted triples only: ontology file plus run-time state, nothing inferred. */
    public function assertedStore(): TripleStore
    {
        $store = new TripleStore();
        foreach ((new RdfXmlParser())->parseFile($this->ontologyPath) as $t) {
            $store->add($t, 'ontology');
        }
        $this->overlay?->apply($store);

        return $store;
    }

    /**
     * Reason over the current knowledge plus extra hypothetical triples without changing anything.
     * Used to ask "would this be consistent?".
     *
     * @param  Triple[]  $extra
     */
    public function whatIf(array $extra): KnowledgeGraph
    {
        $store = $this->assertedStore();
        foreach ($extra as $t) {
            $store->add($t, 'what-if');
        }

        return $this->reason($store);
    }

    private function build(): KnowledgeGraph
    {
        return $this->reason($this->assertedStore());
    }

    private function reason(TripleStore $store): KnowledgeGraph
    {
        $stats = (new Reasoner($this->rules()))->run($store);
        $issues = (new Validator())->validate($store);

        return new KnowledgeGraph($store, $this->rules(), $stats, $issues);
    }
}
