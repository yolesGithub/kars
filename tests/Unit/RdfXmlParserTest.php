<?php

namespace Tests\Unit;

use App\Knowledge\KnowledgeException;
use App\Knowledge\RdfXmlParser;
use App\Knowledge\Term;
use App\Knowledge\Vocab;
use PHPUnit\Framework\TestCase;

class RdfXmlParserTest extends TestCase
{
    private function keys(array $triples): array
    {
        return array_map(fn ($t) => $t->key(), $triples);
    }

    public function test_parses_typed_nodes_resources_and_typed_literals(): void
    {
        $xml = <<<'XML'
        <?xml version="1.0"?>
        <!DOCTYPE rdf:RDF [<!ENTITY ex "http://example.org/">]>
        <rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:owl="http://www.w3.org/2002/07/owl#"
                 xmlns:ex="http://example.org/" xmlns:xsd="http://www.w3.org/2001/XMLSchema#">
          <owl:Class rdf:about="&ex;Drink"/>
          <ex:Drink rdf:about="&ex;Tea">
            <ex:price rdf:datatype="http://www.w3.org/2001/XMLSchema#integer">5000</ex:price>
            <ex:madeBy rdf:resource="http://example.org/Budi"/>
            <ex:name>Green tea</ex:name>
          </ex:Drink>
        </rdf:RDF>
        XML;

        $triples = $this->keys((new RdfXmlParser())->parse($xml));

        $this->assertContains('<http://example.org/Drink> <' . Vocab::TYPE . '> <' . Vocab::OWL . 'Class>', $triples);
        $this->assertContains('<http://example.org/Tea> <' . Vocab::TYPE . '> <http://example.org/Drink>', $triples);
        $this->assertContains('<http://example.org/Tea> <http://example.org/price> "5000"^^number', $triples);
        $this->assertContains('<http://example.org/Tea> <http://example.org/madeBy> <http://example.org/Budi>', $triples);
        $this->assertContains('<http://example.org/Tea> <http://example.org/name> "Green tea"^^' . Vocab::XSD . 'string', $triples);
    }

    public function test_parses_nested_blank_nodes_and_collections_like_protege_restrictions(): void
    {
        $xml = <<<'XML'
        <rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:owl="http://www.w3.org/2002/07/owl#"
                 xmlns:rdfs="http://www.w3.org/2000/01/rdf-schema#">
          <owl:Class rdf:about="http://example.org/Cheap">
            <owl:equivalentClass>
              <owl:Class>
                <owl:intersectionOf rdf:parseType="Collection">
                  <rdf:Description rdf:about="http://example.org/Item"/>
                  <owl:Restriction>
                    <owl:onProperty rdf:resource="http://example.org/price"/>
                    <owl:hasValue>1</owl:hasValue>
                  </owl:Restriction>
                </owl:intersectionOf>
              </owl:Class>
            </owl:equivalentClass>
          </owl:Class>
        </rdf:RDF>
        XML;

        $triples = (new RdfXmlParser())->parse($xml);
        $predicates = array_map(fn ($t) => $t->p->value, $triples);

        $this->assertContains(Vocab::OWL . 'equivalentClass', $predicates);
        $this->assertContains(Vocab::OWL . 'intersectionOf', $predicates);
        $this->assertContains(Vocab::FIRST, $predicates);
        $this->assertContains(Vocab::REST, $predicates);
        $this->assertContains(Vocab::OWL . 'onProperty', $predicates);
    }

    public function test_resolves_relative_iris_against_xml_base(): void
    {
        $xml = '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:rdfs="http://www.w3.org/2000/01/rdf-schema#" xml:base="http://example.org/base/">'
            . '<rdf:Description rdf:about="Thing"><rdfs:seeAlso rdf:resource="#frag"/></rdf:Description></rdf:RDF>';

        $triples = $this->keys((new RdfXmlParser())->parse($xml));

        $this->assertSame(['<http://example.org/base/Thing> <' . Vocab::RDFS . 'seeAlso> <http://example.org/base/#frag>'], $triples);
    }

    public function test_rejects_broken_xml_and_non_rdf_documents(): void
    {
        $this->expectException(KnowledgeException::class);
        (new RdfXmlParser())->parse('<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"><oops></rdf:RDF>');
    }

    public function test_rejects_xml_that_is_not_rdf(): void
    {
        $this->expectException(KnowledgeException::class);
        (new RdfXmlParser())->parse('<html></html>');
    }

    public function test_numeric_literals_of_different_types_are_equal_by_value(): void
    {
        $this->assertTrue(Term::literal(12000)->equals(Term::literal('12000', Vocab::XSD . 'decimal')));
        $this->assertFalse(Term::literal(12000)->equals(Term::literal('12000')));
    }
}
