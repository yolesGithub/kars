<?php

namespace App\Knowledge;


/**
 * Parser for the small rule language (inspired by Jena rules):
 *
 *   # comment lines above a rule become its description
 *   [CanAfford: (?s :hasMoney ?m) (?m :amount ?b) (?i :itemPrice ?p) greaterThanOrEqual(?b ?p)
 *                -> (?s :canAfford ?i)]
 *
 * Terms: ?variable, :localName (canteen namespace), rdf:type / rdfs:label / owl:... / xsd:..., <full IRI>,
 * numbers and "strings". The same body syntax is used by the query console.
 */
class RuleParser
{
    public const BUILTINS = [
        'greaterThan', 'lessThan', 'greaterThanOrEqual', 'lessThanOrEqual',
        'equal', 'notEqual', 'sum', 'difference', 'product',
    ];

    private string $src = '';
    private int $pos = 0;

    /** @return Rule[] */
    public function parseRules(string $text): array
    {
        $rules = [];
        $pendingComment = [];
        // Split into top-level chunks: comments and [ ... ] rules.
        $this->src = $text;
        $this->pos = 0;
        $len = strlen($text);
        while ($this->pos < $len) {
            $this->skipSpace();
            if ($this->pos >= $len) {
                break;
            }
            if ($text[$this->pos] === '#') {
                $end = strpos($text, "\n", $this->pos);
                $end = $end === false ? $len : $end;
                $pendingComment[] = trim(substr($text, $this->pos + 1, $end - $this->pos - 1));
                $this->pos = $end;
                continue;
            }
            if ($text[$this->pos] !== '[') {
                throw $this->error('Expected "[" at the start of a rule');
            }
            $start = $this->pos;
            $this->pos++;
            $this->skipSpace();
            if (! preg_match('/\G([A-Za-z_][\w\-]*)\s*:/', $text, $m, 0, $this->pos)) {
                throw $this->error('A rule must start with a name followed by ":"');
            }
            $name = $m[1];
            $this->pos += strlen($m[0]);
            $body = $this->parseItems('->');
            $this->expect('->');
            $head = $this->parseItems(']');
            $this->expect(']');
            foreach ($head as $h) {
                if ($h['type'] !== 'pattern') {
                    throw $this->error("Rule $name: the head may only contain triple patterns");
                }
            }
            $bodyVars = $this->variablesOf($body);
            foreach ($this->variablesOf($head) as $v) {
                if (! in_array($v, $bodyVars, true)) {
                    throw $this->error("Rule $name: variable ?$v in the head does not appear in the body");
                }
            }
            $rules[] = new Rule($name, $body, $head, trim(substr($text, $start, $this->pos - $start)), implode(' ', array_filter($pendingComment)));
            $pendingComment = [];
        }

        return $rules;
    }

    /** Parse the body of a rule on its own (used by the query console). */
    public function parseBody(string $text): array
    {
        $this->src = trim($text);
        $this->pos = 0;
        $items = $this->parseItems(null);
        if ($this->pos < strlen($this->src)) {
            throw $this->error('Unexpected text');
        }
        if (! $items) {
            throw $this->error('The query is empty');
        }

        return $items;
    }

    /** @return string[] */
    public function variablesOf(array $items): array
    {
        $vars = [];
        $collect = function ($x) use (&$vars) {
            if (is_array($x) && isset($x['var']) && ! in_array($x['var'], $vars, true)) {
                $vars[] = $x['var'];
            }
        };
        foreach ($items as $i) {
            if ($i['type'] === 'pattern') {
                $collect($i['s']);
                $collect($i['p']);
                $collect($i['o']);
            } else {
                array_map($collect, $i['args']);
            }
        }

        return $vars;
    }

    /** Parse items until the terminator (or end of text when null). */
    private function parseItems(?string $until): array
    {
        $items = [];
        $len = strlen($this->src);
        while (true) {
            $this->skipSpace();
            if ($this->pos >= $len) {
                if ($until !== null) {
                    throw $this->error("Expected \"$until\"");
                }
                break;
            }
            if ($until !== null && substr($this->src, $this->pos, strlen($until)) === $until) {
                break;
            }
            $c = $this->src[$this->pos];
            if ($c === '(') {
                $this->pos++;
                $items[] = ['type' => 'pattern', 's' => $this->term(), 'p' => $this->term(), 'o' => $this->term()];
                $this->skipSpace();
                $this->expect(')');
            } elseif ($c === '.' || $c === ',') {
                $this->pos++;
            } elseif (preg_match('/\G([A-Za-z]\w*)\s*\(/', $this->src, $m, 0, $this->pos)) {
                if (! in_array($m[1], self::BUILTINS, true)) {
                    throw $this->error("Unknown builtin \"{$m[1]}\". Available: " . implode(', ', self::BUILTINS));
                }
                $this->pos += strlen($m[0]);
                $args = [];
                while (true) {
                    $this->skipSpace();
                    if (($this->src[$this->pos] ?? '') === ')') {
                        $this->pos++;
                        break;
                    }
                    $args[] = $this->term();
                }
                $items[] = ['type' => 'builtin', 'name' => $m[1], 'args' => $args];
            } else {
                throw $this->error('Expected a triple pattern like (?x :property ?y) or a builtin like greaterThan(?a 5)');
            }
        }

        return $items;
    }

    /** @return Term|array{var: string} */
    private function term(): Term|array
    {
        $this->skipSpace();
        $rest = substr($this->src, $this->pos);
        if (preg_match('/^\?([A-Za-z_]\w*)/', $rest, $m)) {
            $this->pos += strlen($m[0]);

            return ['var' => $m[1]];
        }
        if (preg_match('/^<([^>\s]+)>/', $rest, $m)) {
            $this->pos += strlen($m[0]);

            return Term::iri($m[1]);
        }
        if (preg_match('/^"((?:[^"\\\\]|\\\\.)*)"/', $rest, $m)) {
            $this->pos += strlen($m[0]);

            return Term::literal(stripcslashes($m[1]));
        }
        if (preg_match('/^[+-]?\d+(\.\d+)?(?![\w:])/', $rest, $m)) {
            $this->pos += strlen($m[0]);

            return isset($m[1]) && $m[1] !== '' ? Term::literal((float) $m[0], Vocab::XSD . 'decimal') : Term::literal((int) $m[0]);
        }
        if (preg_match('/^(true|false)(?![\w:])/', $rest, $m)) {
            $this->pos += strlen($m[0]);

            return Term::literal($m[1] === 'true');
        }
        if (preg_match('/^([A-Za-z]*:[\w\-.]*[\w\-]|[A-Za-z]*:)/', $rest, $m)) {
            $iri = Vocab::expand($m[0]);
            if ($iri === null) {
                throw $this->error("Unknown prefix in \"{$m[0]}\". Known prefixes: rdf, rdfs, owl, xsd and the default \":\"");
            }
            $this->pos += strlen($m[0]);

            return Term::iri($iri);
        }

        throw $this->error('Expected a term (?variable, :name, prefix:name, number or "text")');
    }

    private function skipSpace(): void
    {
        $len = strlen($this->src);
        while ($this->pos < $len && ctype_space($this->src[$this->pos])) {
            $this->pos++;
        }
    }

    private function expect(string $token): void
    {
        $this->skipSpace();
        if (substr($this->src, $this->pos, strlen($token)) !== $token) {
            throw $this->error("Expected \"$token\"");
        }
        $this->pos += strlen($token);
    }

    private function error(string $message): KnowledgeException
    {
        $line = substr_count(substr($this->src, 0, $this->pos), "\n") + 1;

        return new KnowledgeException("$message (line $line)");
    }
}
