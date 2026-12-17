<?php

namespace Tests\Unit;

use App\Knowledge\Matcher;
use App\Knowledge\Reasoner;
use App\Knowledge\RuleParser;
use App\Knowledge\Term;
use App\Knowledge\Triple;
use App\Knowledge\TripleStore;
use App\Knowledge\Vocab;
use PHPUnit\Framework\TestCase;

class ReasonerTest extends TestCase
{
    private const EX = 'http://example.org/';

    private function ex(string $n): string
    {
        return self::EX . $n;
    }

    private function store(array $triples): TripleStore
    {
        $s = new TripleStore();
        foreach ($triples as [$a, $b, $c]) {
            $s->add(Triple::of($this->ex($a), str_contains($b, '://') ? $b : $this->ex($b), $c instanceof Term ? $c : (str_contains($c, '://') ? $c : $this->ex($c))));
        }

        return $s;
    }

    public function test_subclass_is_transitive_and_instances_inherit_types(): void
    {
        $s = $this->store([
            ['Noodles', Vocab::SUBCLASS, 'Food'], ['Food', Vocab::SUBCLASS, 'Item'], ['MieGoreng', Vocab::TYPE, 'Noodles'],
        ]);
        (new Reasoner())->run($s);

        $this->assertTrue($s->holds($this->ex('Noodles'), Vocab::SUBCLASS, $this->ex('Item')));
        $this->assertEqualsCanonicalizing([$this->ex('Noodles'), $this->ex('Food'), $this->ex('Item')], $s->typesOf($this->ex('MieGoreng')));
    }

    public function test_domain_range_and_inverse(): void
    {
        $s = $this->store([
            ['orders', Vocab::DOMAIN, 'Student'], ['orders', Vocab::RANGE, 'Item'],
            ['orders', Vocab::OWL . 'inverseOf', 'orderedBy'],
            ['Andi', 'orders', 'Juice'],
        ]);
        (new Reasoner())->run($s);

        $this->assertTrue($s->holds($this->ex('Andi'), Vocab::TYPE, $this->ex('Student')));
        $this->assertTrue($s->holds($this->ex('Juice'), Vocab::TYPE, $this->ex('Item')));
        $this->assertTrue($s->holds($this->ex('Juice'), $this->ex('orderedBy'), $this->ex('Andi')));
    }

    public function test_range_does_not_type_literals(): void
    {
        $s = $this->store([['price', Vocab::RANGE, 'Thing'], ['Tea', 'price', Term::literal(5)]]);
        (new Reasoner())->run($s);

        $this->assertSame(0, $s->inferredCount());
    }

    public function test_top_property_is_not_used_for_subproperty_inference(): void
    {
        $s = $this->store([['p', Vocab::SUBPROPERTY, Vocab::OWL . 'topObjectProperty'], ['a', 'p', 'b']]);
        (new Reasoner())->run($s);

        $this->assertSame(0, $s->inferredCount());
    }

    public function test_rules_chain_to_a_fixpoint_and_use_builtins(): void
    {
        $rules = (new RuleParser())->parseRules(<<<'R'
        [Available: (?i <http://example.org/stock> ?q) greaterThan(?q 0) -> (?i rdf:type <http://example.org/Available>)]
        [Cheap: (?i rdf:type <http://example.org/Available>) (?i <http://example.org/price> ?p) lessThan(?p 15000) -> (?i <http://example.org/offer> "yes")]
        R);
        $s = $this->store([
            ['Tea', 'stock', Term::literal(3)], ['Tea', 'price', Term::literal(12000)],
            ['Steak', 'stock', Term::literal(3)], ['Steak', 'price', Term::literal(90000)],
            ['Gone', 'stock', Term::literal(0)], ['Gone', 'price', Term::literal(1000)],
        ]);
        $stats = (new Reasoner($rules))->run($s);

        $this->assertTrue($s->holds($this->ex('Tea'), $this->ex('offer'), Term::literal('yes')));
        $this->assertFalse($s->holds($this->ex('Steak'), $this->ex('offer'), Term::literal('yes')));
        $this->assertFalse($s->holds($this->ex('Gone'), Vocab::TYPE, $this->ex('Available')));
        $this->assertSame(['Available' => 2, 'Cheap' => 1], $stats['byRule']);
    }

    public function test_justification_lists_the_premises(): void
    {
        $rules = (new RuleParser())->parseRules('[R: (?a <http://example.org/p> ?b) (?b <http://example.org/p> ?c) -> (?a <http://example.org/q> ?c)]');
        $s = $this->store([['x', 'p', 'y'], ['y', 'p', 'z']]);
        (new Reasoner($rules))->run($s);

        $j = $s->justification(Triple::of($this->ex('x'), $this->ex('q'), $this->ex('z')));
        $this->assertNotNull($j);
        $this->assertSame('R', $j->name);
        $this->assertCount(2, $j->premises);
    }

    public function test_running_twice_gives_the_same_result(): void
    {
        $s = $this->store([['A', Vocab::SUBCLASS, 'B'], ['x', Vocab::TYPE, 'A']]);
        $r = new Reasoner();
        $r->run($s);
        $first = $s->count();
        $r->run($s);

        $this->assertSame($first, $s->count());
    }

    public function test_matcher_sum_builtin_binds_a_variable(): void
    {
        $s = $this->store([['a', 'price', Term::literal(10)], ['b', 'price', Term::literal(5)]]);
        $body = (new RuleParser())->parseBody('(?x <http://example.org/price> ?p) (?y <http://example.org/price> ?q) notEqual(?x ?y) sum(?p ?q ?t) equal(?t 15)');

        $this->assertCount(2, Matcher::solve($body, $s));
    }

    public function test_a_query_that_is_too_broad_is_stopped(): void
    {
        $s = new TripleStore();
        for ($i = 0; $i < 60; $i++) {
            $s->add(Triple::of($this->ex("n$i"), $this->ex('p'), $this->ex('n' . (($i + 1) % 60))));
        }
        $body = (new RuleParser())->parseBody('(?a ?p1 ?b) (?c ?p2 ?d) (?e ?p3 ?f) (?g ?p4 ?h)');

        $this->expectException(\App\Knowledge\KnowledgeException::class);
        $this->expectExceptionMessage('Add more specific patterns');
        Matcher::solve($body, $s);
    }
}
