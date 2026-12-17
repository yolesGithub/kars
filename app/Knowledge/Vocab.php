<?php

namespace App\Knowledge;

/** Namespaces, well-known IRIs and helpers for turning IRIs into readable text. */
final class Vocab
{
    public const RDF = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#';
    public const RDFS = 'http://www.w3.org/2000/01/rdf-schema#';
    public const OWL = 'http://www.w3.org/2002/07/owl#';
    public const XSD = 'http://www.w3.org/2001/XMLSchema#';
    /** Namespace of the canteen ontology. */
    public const NS = 'https://campus-canteen.example/ontology#';

    public const TYPE = self::RDF . 'type';
    public const FIRST = self::RDF . 'first';
    public const REST = self::RDF . 'rest';
    public const NIL = self::RDF . 'nil';
    public const LABEL = self::RDFS . 'label';
    public const COMMENT = self::RDFS . 'comment';
    public const SUBCLASS = self::RDFS . 'subClassOf';
    public const SUBPROPERTY = self::RDFS . 'subPropertyOf';
    public const DOMAIN = self::RDFS . 'domain';
    public const RANGE = self::RDFS . 'range';

    public const NUMERIC_TYPES = [
        self::XSD . 'integer', self::XSD . 'int', self::XSD . 'long', self::XSD . 'short',
        self::XSD . 'nonNegativeInteger', self::XSD . 'positiveInteger',
        self::XSD . 'decimal', self::XSD . 'double', self::XSD . 'float',
    ];

    /** Prefixes used for display and for the rule/query languages. */
    public const PREFIXES = [
        'rdf' => self::RDF,
        'rdfs' => self::RDFS,
        'owl' => self::OWL,
        'xsd' => self::XSD,
        '' => self::NS,
    ];

    public static function ns(string $local): string
    {
        return self::NS . $local;
    }

    /** "http://.../CanteenSystem#Nasi_Rames" => ":Nasi_Rames", rdf:type => "rdf:type" */
    public static function shorten(string $iri): string
    {
        foreach (self::PREFIXES as $prefix => $ns) {
            if (str_starts_with($iri, $ns)) {
                return $prefix . ':' . substr($iri, strlen($ns));
            }
        }

        return $iri;
    }

    /** Local name of an IRI ("Nasi_Rames"), used in URLs. */
    public static function local(string $iri): string
    {
        foreach (self::PREFIXES as $ns) {
            if (str_starts_with($iri, $ns)) {
                return substr($iri, strlen($ns));
            }
        }
        $pos = max(strrpos($iri, '#') ?: 0, strrpos($iri, '/') ?: 0);

        return $pos ? substr($iri, $pos + 1) : $iri;
    }

    /** Expand "rdf:type", ":Student" or a full IRI to an absolute IRI. Returns null when it is not a name. */
    public static function expand(string $name): ?string
    {
        if (preg_match('/^<(.+)>$/', $name, $m)) {
            return $m[1];
        }
        if (preg_match('/^([A-Za-z]*):([^\s:]*)$/', $name, $m) && array_key_exists($m[1], self::PREFIXES)) {
            return self::PREFIXES[$m[1]] . $m[2];
        }
        if (preg_match('#^https?://#', $name)) {
            return $name;
        }

        return null;
    }
}
