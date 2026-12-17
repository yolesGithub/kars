<?php

namespace Tests\Unit;

use App\Knowledge\Reasoner;
use App\Knowledge\Term;
use App\Knowledge\Triple;
use App\Knowledge\TripleStore;
use App\Knowledge\Validator;
use App\Knowledge\Vocab;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    private const EX = 'http://example.org/';

    private function check(array $triples): array
    {
        $s = new TripleStore();
        foreach ($triples as [$a, $b, $c]) {
            $s->add(Triple::of(self::EX . $a, str_contains($b, '://') ? $b : self::EX . $b, $c instanceof Term ? $c : (str_contains($c, '://') ? $c : self::EX . $c)));
        }
        (new Reasoner())->run($s);

        return (new Validator())->validate($s);
    }

    public function test_consistent_data_has_no_errors(): void
    {
        $issues = $this->check([['Food', Vocab::OWL . 'disjointWith', 'Drink'], ['Tea', Vocab::TYPE, 'Drink']]);

        $this->assertSame([], array_filter($issues, fn ($i) => $i['severity'] === 'error'));
    }

    public function test_disjoint_classes_are_detected_also_through_subclasses(): void
    {
        $issues = $this->check([
            ['Food', Vocab::OWL . 'disjointWith', 'Drink'], ['Noodles', Vocab::SUBCLASS, 'Food'],
            ['Tea', Vocab::TYPE, 'Drink'], ['Tea', Vocab::TYPE, 'Noodles'],
        ]);

        $this->assertCount(1, $issues);
        $this->assertSame('Disjoint classes', $issues[0]['category']);
        $this->assertCount(3, $issues[0]['evidence']);
    }

    public function test_domain_inference_can_cause_an_inconsistency(): void
    {
        $issues = $this->check([
            ['Student', Vocab::OWL . 'disjointWith', 'Staff'], ['StudentID', Vocab::DOMAIN, 'Student'], ['StaffID', Vocab::DOMAIN, 'Staff'],
            ['Lin', 'StudentID', Term::literal('A9')], ['Lin', 'StaffID', Term::literal('S9')],
        ]);

        $this->assertSame('Disjoint classes', $issues[0]['category']);
    }

    public function test_functional_property_with_two_values_is_an_error(): void
    {
        $issues = $this->check([
            ['price', Vocab::TYPE, Vocab::OWL . 'FunctionalProperty'],
            ['Tea', 'price', Term::literal(5000)], ['Tea', 'price', Term::literal(6000)],
        ]);

        $this->assertSame('Functional property', $issues[0]['category']);
    }

    public function test_same_numeric_value_in_two_datatypes_is_not_two_values(): void
    {
        $issues = $this->check([
            ['price', Vocab::TYPE, Vocab::OWL . 'FunctionalProperty'],
            ['Tea', 'price', Term::literal(5000)], ['Tea', 'price', Term::literal('5000', Vocab::XSD . 'decimal')],
        ]);

        $this->assertSame([], $issues);
    }

    public function test_datatype_range(): void
    {
        $int = Vocab::XSD . 'integer';
        $ok = $this->check([['price', Vocab::RANGE, $int], ['Tea', 'price', Term::literal('12000', Vocab::XSD . 'decimal')]]);
        $bad = $this->check([['price', Vocab::RANGE, $int], ['Tea', 'price', Term::literal('lots')], ['Cake', 'price', Term::literal('12.5', Vocab::XSD . 'decimal')]]);

        $this->assertSame([], $ok);
        $this->assertCount(2, $bad);
        $this->assertSame('Datatype range', $bad[0]['category']);
    }

    public function test_disjoint_properties_share_no_pair(): void
    {
        $issues = $this->check([
            ['a', Vocab::OWL . 'propertyDisjointWith', 'b'],
            ['x', 'a', Term::literal('1')], ['x', 'b', Term::literal('2')],
        ]);
        $this->assertSame([], $issues);

        $issues = $this->check([
            ['a', Vocab::OWL . 'propertyDisjointWith', 'b'],
            ['x', 'a', Term::literal('1')], ['x', 'b', Term::literal('1')],
        ]);
        $this->assertSame('Disjoint properties', $issues[0]['category']);
    }
}
