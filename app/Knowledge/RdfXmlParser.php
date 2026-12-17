<?php

namespace App\Knowledge;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Parser for RDF/XML, the format Protege saves OWL ontologies in.
 * It supports typed nodes, nested nodes (OWL restrictions), blank nodes, rdf:parseType
 * Resource/Collection/Literal, xml:base, rdf:ID and entity declarations.
 */
class RdfXmlParser
{
    private int $blankCounter = 0;
    /** @var Triple[] */
    private array $triples = [];

    /** @return Triple[] */
    public function parse(string $xml, string $source = 'ontology'): array
    {
        $this->triples = [];
        $this->blankCounter = 0;

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($xml, LIBXML_NONET);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $ok) {
            $msg = $errors ? trim($errors[0]->message) . ' (line ' . $errors[0]->line . ')' : 'unknown error';
            throw new KnowledgeException('The ontology file is not valid XML: ' . $msg);
        }

        $root = $doc->documentElement;
        if ($root->namespaceURI !== Vocab::RDF || $root->localName !== 'RDF') {
            throw new KnowledgeException('The ontology file must be an RDF/XML document with an rdf:RDF root element.');
        }

        $base = $root->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'base') ?: '';
        foreach ($this->childElements($root) as $child) {
            $this->nodeElement($child, $base);
        }

        return $this->triples;
    }

    public function parseFile(string $path): array
    {
        $xml = @file_get_contents($path);
        if ($xml === false) {
            throw new KnowledgeException("Cannot read ontology file: $path");
        }

        return $this->parse($xml);
    }

    private function emit(Term $s, string $p, Term $o): void
    {
        $this->triples[] = new Triple($s, Term::iri($p), $o);
    }

    /** @return DOMElement[] */
    private function childElements(DOMNode $node): array
    {
        $out = [];
        foreach ($node->childNodes as $c) {
            if ($c instanceof DOMElement) {
                $out[] = $c;
            }
        }

        return $out;
    }

    private function baseOf(DOMElement $el, string $inherited): string
    {
        $b = $el->getAttributeNS('http://www.w3.org/XML/1998/namespace', 'base');

        return $b !== '' ? $this->resolve($b, $inherited) : $inherited;
    }

    /** Parse a node element and return the term for the node it describes. */
    private function nodeElement(DOMElement $el, string $base): Term
    {
        $base = $this->baseOf($el, $base);
        $about = $el->getAttributeNS(Vocab::RDF, 'about');
        $id = $el->getAttributeNS(Vocab::RDF, 'ID');
        $nodeId = $el->getAttributeNS(Vocab::RDF, 'nodeID');

        if ($el->hasAttributeNS(Vocab::RDF, 'about')) {
            $subject = Term::iri($this->resolve($about, $base));
        } elseif ($id !== '') {
            $subject = Term::iri($this->resolve('#' . $id, $base));
        } elseif ($nodeId !== '') {
            $subject = Term::blank($nodeId);
        } else {
            $subject = Term::blank('b' . (++$this->blankCounter));
        }

        $elementIri = ($el->namespaceURI ?? '') . $el->localName;
        if ($elementIri !== Vocab::RDF . 'Description') {
            $this->emit($subject, Vocab::TYPE, Term::iri($elementIri));
        }

        // property attributes
        foreach ($el->attributes as $attr) {
            $ns = $attr->namespaceURI ?? '';
            if ($ns === '' || $ns === 'http://www.w3.org/XML/1998/namespace' || $ns === 'http://www.w3.org/2000/xmlns/') {
                continue;
            }
            if ($ns === Vocab::RDF && in_array($attr->localName, ['about', 'ID', 'nodeID'], true)) {
                continue;
            }
            if ($ns === Vocab::RDF && $attr->localName === 'type') {
                $this->emit($subject, Vocab::TYPE, Term::iri($this->resolve($attr->value, $base)));
                continue;
            }
            $this->emit($subject, $ns . $attr->localName, Term::literal($attr->value));
        }

        $li = 0;
        foreach ($this->childElements($el) as $prop) {
            $this->propertyElement($subject, $prop, $base, $li);
        }

        return $subject;
    }

    private function propertyElement(Term $subject, DOMElement $el, string $base, int &$li): void
    {
        $base = $this->baseOf($el, $base);
        $predicate = ($el->namespaceURI ?? '') . $el->localName;
        if ($predicate === Vocab::RDF . 'li') {
            $predicate = Vocab::RDF . '_' . (++$li);
        }

        $parseType = $el->getAttributeNS(Vocab::RDF, 'parseType');
        $children = $this->childElements($el);

        if ($el->hasAttributeNS(Vocab::RDF, 'resource')) {
            $object = Term::iri($this->resolve($el->getAttributeNS(Vocab::RDF, 'resource'), $base));
            $this->emit($subject, $predicate, $object);

            return;
        }
        if ($el->hasAttributeNS(Vocab::RDF, 'nodeID')) {
            $object = Term::blank($el->getAttributeNS(Vocab::RDF, 'nodeID'));
            $this->emit($subject, $predicate, $object);

            return;
        }
        if ($parseType === 'Resource') {
            $object = Term::blank('b' . (++$this->blankCounter));
            $this->emit($subject, $predicate, $object);
            $n = 0;
            foreach ($children as $child) {
                $this->propertyElement($object, $child, $base, $n);
            }

            return;
        }
        if ($parseType === 'Collection') {
            $head = $this->collection($children, $base);
            $this->emit($subject, $predicate, $head);

            return;
        }
        if ($parseType === 'Literal') {
            $inner = '';
            foreach ($el->childNodes as $c) {
                $inner .= $el->ownerDocument->saveXML($c);
            }
            $this->emit($subject, $predicate, Term::literal($inner, Vocab::RDF . 'XMLLiteral'));

            return;
        }
        if ($children) {
            $object = $this->nodeElement($children[0], $base);
            $this->emit($subject, $predicate, $object);

            return;
        }

        $datatype = $el->getAttributeNS(Vocab::RDF, 'datatype');
        $text = $el->textContent;
        $this->emit($subject, $predicate, Term::literal($text, $datatype !== '' ? $this->resolve($datatype, $base) : null));
    }

    /** @param DOMElement[] $items */
    private function collection(array $items, string $base): Term
    {
        if (! $items) {
            return Term::iri(Vocab::NIL);
        }
        $head = null;
        $previous = null;
        foreach ($items as $item) {
            $cell = Term::blank('b' . (++$this->blankCounter));
            $head ??= $cell;
            if ($previous) {
                $this->emit($previous, Vocab::REST, $cell);
            }
            $this->emit($cell, Vocab::FIRST, $this->nodeElement($item, $base));
            $previous = $cell;
        }
        $this->emit($previous, Vocab::REST, Term::iri(Vocab::NIL));

        return $head;
    }

    private function resolve(string $ref, string $base): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9+.\-]*:/', $ref)) {
            return $ref;
        }
        if ($base === '') {
            return $ref;
        }
        $base = explode('#', $base)[0];
        if ($ref === '') {
            return $base;
        }
        if ($ref[0] === '#') {
            return $base . $ref;
        }
        if ($ref[0] === '/') {
            return preg_replace('#^([A-Za-z][A-Za-z0-9+.\-]*://[^/]*).*$#', '$1', $base) . $ref;
        }

        return substr($base, 0, (int) strrpos($base, '/') + 1) . $ref;
    }
}
