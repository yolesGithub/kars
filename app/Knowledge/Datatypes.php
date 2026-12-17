<?php

namespace App\Knowledge;

/** Checks whether a literal belongs to the value space of an XSD datatype. */
final class Datatypes
{
    private const INTEGER_TYPES = ['integer', 'int', 'long', 'short', 'nonNegativeInteger', 'positiveInteger'];

    public static function isKnown(string $rangeIri): bool
    {
        return str_starts_with($rangeIri, Vocab::XSD);
    }

    public static function isValid(Term $literal, string $rangeIri): bool
    {
        if (! $literal->isLiteral() || ! self::isKnown($rangeIri)) {
            return $literal->isLiteral();
        }
        $range = substr($rangeIri, strlen(Vocab::XSD));
        $value = trim($literal->value);
        $type = $literal->datatype ? substr($literal->datatype, strlen(Vocab::XSD)) : 'string';
        $numericLiteral = in_array($literal->datatype, Vocab::NUMERIC_TYPES, true);

        if (in_array($range, self::INTEGER_TYPES, true)) {
            if (! $numericLiteral || ! is_numeric($value) || (float) $value != floor((float) $value)) {
                return false;
            }

            return match ($range) {
                'nonNegativeInteger' => (float) $value >= 0,
                'positiveInteger' => (float) $value > 0,
                default => true,
            };
        }

        return match ($range) {
            'decimal', 'double', 'float' => $numericLiteral && is_numeric($value),
            'boolean' => $type === 'boolean' && in_array($value, ['true', 'false', '0', '1'], true),
            'dateTime' => $type === 'dateTime' && strtotime($value) !== false,
            'date' => $type === 'date' && strtotime($value) !== false,
            'string' => $type === 'string',
            default => true,
        };
    }

    public static function name(string $rangeIri): string
    {
        return str_replace(Vocab::XSD, 'xsd:', $rangeIri);
    }
}
