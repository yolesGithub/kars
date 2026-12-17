<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\KnowledgeException;
use App\Knowledge\Term;
use App\Knowledge\Triple;
use App\Knowledge\Vocab;
use Illuminate\Http\Request;

class ConsistencyController extends Controller
{
    public const EXAMPLES = [
        ['label' => 'Nasi goreng is also a drink', 'subject' => 'Nasi_Rames', 'predicate' => 'rdf:type', 'object' => ':Drink'],
        ['label' => 'Sari is also a staff member', 'subject' => 'Sari', 'predicate' => 'rdf:type', 'object' => ':Staff'],
        ['label' => 'Air_Mineral gets a second price', 'subject' => 'Air_Mineral', 'predicate' => ':itemPrice', 'object' => '9000'],
        ['label' => 'Citra studies with a text balance', 'subject' => 'Wallet_Citra', 'predicate' => ':amount', 'object' => '"lots"'],
        ['label' => 'Budi orders Es_Campur (harmless)', 'subject' => 'Budi', 'predicate' => ':orders', 'object' => ':Es_Campur'],
    ];

    public function index(Request $request, KnowledgeBase $kb)
    {
        $g = $kb->graph();
        $whatIf = null;
        $error = null;
        $input = $request->only('subject', 'predicate', 'object');

        if ($request->filled('subject') && $request->filled('predicate') && $request->filled('object')) {
            try {
                $triple = $this->parseTriple($input);
                $result = $kb->whatIf([$triple]);
                $whatIf = [
                    'triple' => $triple,
                    'graph' => $result,
                    'text' => $result->describe($triple),
                    'newIssues' => array_values(array_filter($result->issues, fn ($i) => $i['severity'] === 'error')),
                    'newInferred' => max(0, $result->store->inferredCount() - $g->store->inferredCount()),
                ];
            } catch (KnowledgeException $e) {
                $error = $e->getMessage();
            }
        }

        return view('consistency', [
            'g' => $g,
            'input' => $input,
            'whatIf' => $whatIf,
            'error' => $error,
            'examples' => self::EXAMPLES,
        ]);
    }

    /** Subject is a local name, predicate and object use the same notation as the query console. */
    private function parseTriple(array $in): Triple
    {
        $subject = Vocab::ns(trim($in['subject']));
        $predicate = Vocab::expand(trim($in['predicate']));
        if (! $predicate) {
            throw new KnowledgeException('The predicate must look like :itemPrice or rdf:type.');
        }
        $o = trim($in['object']);
        if (preg_match('/^"(.*)"$/s', $o, $m)) {
            $object = Term::literal($m[1]);
        } elseif (preg_match('/^[+-]?\d+$/', $o)) {
            $object = Term::literal((int) $o);
        } elseif ($iri = Vocab::expand($o)) {
            $object = Term::iri($iri);
        } else {
            throw new KnowledgeException('The object must be :Name, a number or "text" in quotes.');
        }

        return new Triple(Term::iri($subject), Term::iri($predicate), $object);
    }
}
