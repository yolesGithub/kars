<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Vocab;
use Illuminate\Http\Request;

class RulesController extends Controller
{
    public function index(Request $request, KnowledgeBase $kb)
    {
        $g = $kb->graph();
        $filter = (string) $request->query('by', '');
        $inferred = array_values(array_filter($g->store->inferred(), fn ($t) => $filter === '' || $g->store->justification($t)->name === $filter));
        // Hide the pure schema closure (subclass/subproperty) behind a flag: it is long and not the interesting part.
        if (! $request->boolean('schema')) {
            $inferred = array_values(array_filter($inferred, fn ($t) => ! in_array($t->p->value, [Vocab::SUBCLASS, Vocab::SUBPROPERTY], true)));
        }
        usort($inferred, fn ($a, $b) => [$g->store->justification($a)->kind === 'rule' ? 0 : 1, $g->store->justification($a)->name, $g->describe($a)]
            <=> [$g->store->justification($b)->kind === 'rule' ? 0 : 1, $g->store->justification($b)->name, $g->describe($b)]);

        return view('rules', [
            'g' => $g,
            'rules' => $g->rules,
            'byRule' => $g->stats['byRule'],
            'inferred' => $inferred,
            'filter' => $filter,
            'showSchema' => $request->boolean('schema'),
            'rulesText' => $kb->rulesText(),
        ]);
    }

    public function explain(Request $request, KnowledgeBase $kb)
    {
        $g = $kb->graph();
        abort_unless($g->store->get((string) $request->query('key')), 404);

        return view('explain', ['g' => $g, 'tree' => $g->explain((string) $request->query('key'))]);
    }
}
