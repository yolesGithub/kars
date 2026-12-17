<?php

namespace App\Knowledge;

/** Records why an inferred triple holds: which axiom or rule fired and on which premises. */
final class Justification
{
    /**
     * @param  string  $kind  'rdfs', 'owl' or 'rule'
     * @param  string  $name  name of the inference pattern or rule, e.g. "rdfs9" or "CanAfford"
     * @param  string[]  $premises  keys of the triples the inference was based on
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $name,
        public readonly string $description,
        public readonly array $premises = [],
    ) {}
}
