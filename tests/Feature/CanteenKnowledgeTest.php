<?php

namespace Tests\Feature;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The shipped ontology and rules, checked against the facts a canteen user expects. */
class CanteenKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    private function names(array $iris): array
    {
        $names = array_map(fn ($i) => Vocab::local($i), $iris);
        sort($names);

        return $names;
    }

    public function test_shipped_knowledge_base_is_consistent(): void
    {
        $g = app(KnowledgeBase::class)->graph();

        $this->assertSame([], $g->errors(), json_encode($g->errors()));
        $this->assertSame([], $g->warnings());
        $this->assertGreaterThan(50, $g->store->inferredCount());
    }

    public function test_class_hierarchy_is_inferred(): void
    {
        $store = app(KnowledgeBase::class)->graph()->store;

        $this->assertEqualsCanonicalizing(
            [Vocab::ns('NoodleDish'), Vocab::ns('Food'), Vocab::ns('Item'), Vocab::ns('AvailableItem'), Vocab::OWL . 'NamedIndividual'],
            $store->typesOf(Vocab::ns('Mie_Ayam')),
        );
        $this->assertTrue($store->holds(Vocab::ns('Sari'), Vocab::TYPE, Vocab::ns('Person')));
    }

    public function test_stock_status_comes_from_the_rules(): void
    {
        $store = app(KnowledgeBase::class)->graph()->store;

        $this->assertSame(['Es_Campur'], $this->names($store->instancesOf(Vocab::ns('SoldOutItem'))));
        $this->assertSame(['Air_Mineral', 'Sate_Ayam'], $this->names($store->instancesOf(Vocab::ns('LowStockItem'))));
        $this->assertCount(7, $store->instancesOf(Vocab::ns('AvailableItem')));
    }

    public function test_who_can_order_what(): void
    {
        $store = app(KnowledgeBase::class)->graph()->store;
        $orderable = fn (string $who) => $this->names(array_map(fn ($t) => $t->value, $store->objects(Vocab::ns($who), Vocab::ns('canOrder'))));

        // Sari (50.000) can buy everything that is available, Es_Campur is sold out
        $this->assertSame(['Air_Mineral', 'Es_Teh', 'Jus_Alpukat', 'Mie_Ayam', 'Nasi_Rames', 'Sate_Ayam', 'Soto_Ayam'], $orderable('Sari'));
        // Andi (15.000) can afford the cheap drinks only; Es_Campur costs 15.000 but is sold out
        $this->assertSame(['Air_Mineral', 'Es_Teh', 'Jus_Alpukat'], $orderable('Andi'));
        // Citra (8.000) cannot afford anything
        $this->assertSame([], $orderable('Citra'));
    }

    public function test_every_conclusion_has_an_explanation_down_to_asserted_facts(): void
    {
        $g = app(KnowledgeBase::class)->graph();
        $key = \App\Knowledge\Triple::of(Vocab::ns('Sari'), Vocab::ns('canOrder'), Vocab::ns('Air_Mineral'))->key();

        $tree = $g->explain($key);

        $this->assertTrue($tree['inferred']);
        $this->assertSame('CanOrder', $tree['name']);
        $leaves = [];
        $walk = function ($n) use (&$walk, &$leaves) {
            $n['children'] ? array_map($walk, $n['children']) : $leaves[] = $n;
        };
        $walk($tree);
        $this->assertNotEmpty($leaves);
        foreach ($leaves as $leaf) {
            $this->assertFalse($leaf['inferred'], 'leaf should be given: ' . $leaf['text']);
        }
    }

    public function test_query_with_and_without_reasoning(): void
    {
        $g = app(KnowledgeBase::class)->graph();
        $q = '(?x rdf:type :Food)';

        $this->assertCount(4, $g->query($q)['rows']);
        $this->assertCount(0, $g->query($q, false)['rows']); // nobody is asserted to be plain Food
    }
}
