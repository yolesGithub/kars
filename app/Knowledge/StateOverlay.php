<?php

namespace App\Knowledge;

/**
 * Adds run-time facts (receipts, stock and wallet changes) to the triples that were read from the ontology file.
 * The ontology holds the schema and the starting data, the overlay holds what happened since.
 */
interface StateOverlay
{
    public function apply(TripleStore $store): void;
}
