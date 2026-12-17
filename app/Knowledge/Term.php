<?php

namespace App\Knowledge;

/**
 * An RDF term: an IRI, a blank node or a typed literal.
 * Terms are immutable and can be compared through key().
 */
final class Term
{
    public const IRI = 'iri';
    public const BLANK = 'blank';
    public const LITERAL = 'literal';

    private function __construct(
        public readonly string $kind,
        public readonly string $value,
        public readonly ?string $datatype = null,
    ) {}

    public static function iri(string $iri): self
    {
        return new self(self::IRI, $iri);
    }

    public static function blank(string $id): self
    {
        return new self(self::BLANK, $id);
    }

    public static function literal(string|int|float|bool $value, ?string $datatype = null): self
    {
        if (is_bool($value)) {
            return new self(self::LITERAL, $value ? 'true' : 'false', $datatype ?? Vocab::XSD . 'boolean');
        }
        if (is_int($value)) {
            return new self(self::LITERAL, (string) $value, $datatype ?? Vocab::XSD . 'integer');
        }
        if (is_float($value)) {
            return new self(self::LITERAL, rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.'), $datatype ?? Vocab::XSD . 'decimal');
        }

        return new self(self::LITERAL, $value, $datatype ?? Vocab::XSD . 'string');
    }

    public function isIri(): bool
    {
        return $this->kind === self::IRI;
    }

    public function isLiteral(): bool
    {
        return $this->kind === self::LITERAL;
    }

    public function isBlank(): bool
    {
        return $this->kind === self::BLANK;
    }

    public function isResource(): bool
    {
        return $this->kind !== self::LITERAL;
    }

    public function isNumeric(): bool
    {
        return $this->isLiteral() && in_array($this->datatype, Vocab::NUMERIC_TYPES, true) && is_numeric($this->value);
    }

    public function number(): int|float
    {
        $n = $this->value + 0;

        return $n;
    }

    /** Unique string used for hashing and equality. */
    public function key(): string
    {
        return match ($this->kind) {
            self::IRI => '<' . $this->value . '>',
            self::BLANK => '_:' . $this->value,
            // numeric literals of different numeric types but the same value are equal
            default => $this->isNumeric()
                ? '"' . $this->number() . '"^^number'
                : '"' . $this->value . '"^^' . $this->datatype,
        };
    }

    public function equals(Term $other): bool
    {
        return $this->key() === $other->key();
    }

    public function __toString(): string
    {
        return $this->key();
    }
}
