<?php

namespace Tests\Unit;

use App\Knowledge\KnowledgeException;
use App\Knowledge\RuleParser;
use App\Knowledge\Term;
use PHPUnit\Framework\TestCase;

class RuleParserTest extends TestCase
{
    public function test_parses_rules_with_comments_names_and_builtins(): void
    {
        $rules = (new RuleParser())->parseRules(<<<'R'
        # Cheap things are offered.
        [Cheap: (?i :itemPrice ?p) lessThan(?p 15000) -> (?i rdf:type :Offer)]
        R);

        $this->assertCount(1, $rules);
        $this->assertSame('Cheap', $rules[0]->name);
        $this->assertSame('Cheap things are offered.', $rules[0]->comment);
        $this->assertCount(2, $rules[0]->body);
        $this->assertSame('builtin', $rules[0]->body[1]['type']);
        $this->assertInstanceOf(Term::class, $rules[0]->body[1]['args'][1]);
    }

    public function test_the_shipped_rule_file_parses(): void
    {
        $rules = (new RuleParser())->parseRules(file_get_contents(__DIR__ . '/../../resources/knowledge/rules.rules'));

        $this->assertGreaterThanOrEqual(8, count($rules));
        $this->assertContains('CanOrder', array_map(fn ($r) => $r->name, $rules));
    }

    public function test_unknown_builtin_is_reported_with_a_line_number(): void
    {
        $this->expectException(KnowledgeException::class);
        $this->expectExceptionMessage('Unknown builtin "bigger"');
        (new RuleParser())->parseRules("[R: (?a :p ?b)\n bigger(?b 3) -> (?a :q ?b)]");
    }

    public function test_head_variable_must_appear_in_body(): void
    {
        $this->expectException(KnowledgeException::class);
        $this->expectExceptionMessage('variable ?z');
        (new RuleParser())->parseRules('[R: (?a :p ?b) -> (?a :q ?z)]');
    }

    public function test_unknown_prefix_is_reported(): void
    {
        $this->expectException(KnowledgeException::class);
        (new RuleParser())->parseBody('(?a foo:bar ?b)');
    }

    public function test_empty_query_is_rejected(): void
    {
        $this->expectException(KnowledgeException::class);
        (new RuleParser())->parseBody('   ');
    }
}
