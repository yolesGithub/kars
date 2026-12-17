<?php

namespace App\Knowledge;

/** A single RDF statement (subject, predicate, object). */
final class Triple
{
    private ?string $key = null;

    public function __construct(
        public readonly Term $s,
        public readonly Term $p,
        public readonly Term $o,
    ) {}

    public static function of(string $s, string $p, Term|string $o): self
    {
        return new self(Term::iri($s), Term::iri($p), $o instanceof Term ? $o : Term::iri($o));
    }

    public function key(): string
    {
        return $this->key ??= $this->s->key() . ' ' . $this->p->key() . ' ' . $this->o->key();
    }
}
