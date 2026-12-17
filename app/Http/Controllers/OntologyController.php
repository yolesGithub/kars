<?php

namespace App\Http\Controllers;

use App\Knowledge\KnowledgeBase;
use App\Knowledge\Term;
use App\Knowledge\Vocab;

class OntologyController extends Controller
{
    public function index(KnowledgeBase $kb)
    {
        $g = $kb->graph();

        return view('ontology.index', [
            'g' => $g,
            'graphData' => $this->graphData($kb),
        ]);
    }

    /** One page for any resource: a class, a property or an individual. */
    public function show(KnowledgeBase $kb, string $name)
    {
        $g = $kb->graph();
        $iri = $g->resolveLocal($name);
        abort_unless($iri, 404);

        $types = $g->store->typesOf($iri);
        $kind = match (true) {
            in_array(Vocab::OWL . 'Class', $types, true) => 'class',
            in_array(Vocab::OWL . 'ObjectProperty', $types, true) || in_array(Vocab::OWL . 'DatatypeProperty', $types, true) => 'property',
            default => 'individual',
        };

        return view('ontology.show', [
            'g' => $g,
            'iri' => $iri,
            'kind' => $kind,
            'facts' => $g->factsAbout($iri),
            'incoming' => $g->factsPointingTo($iri),
            'propertyInfo' => $kind === 'property' ? $g->propertyInfo($iri) : null,
            'instances' => $kind === 'class' ? $g->instances($iri) : [],
            'direct' => $kind === 'class' ? $g->directInstances($iri) : [],
            'subclasses' => $kind === 'class' ? $g->directSubclasses($iri) : [],
        ]);
    }

    /** Nodes and edges of the knowledge graph for the visualisation (individuals and object-property links). */
    private function graphData(KnowledgeBase $kb): array
    {
        $g = $kb->graph();
        $skip = [Vocab::TYPE];
        $nodes = [];
        $edges = [];
        foreach ($g->individuals() as $iri) {
            $types = $g->store->match(Term::iri($iri), Term::iri(Vocab::TYPE));
            $direct = null;
            foreach ($types as $t) {
                if (! $g->store->isInferred($t) && ! str_starts_with($t->o->value, Vocab::OWL)) {
                    $direct = $t->o->value;
                }
            }
            $nodes[$iri] = ['id' => Vocab::local($iri), 'label' => $g->label($iri), 'group' => $direct ? $g->label($direct) : 'Thing'];
        }
        foreach ($g->store->all() as $t) {
            if ($t->p->isIri() && $t->o->isIri() && isset($nodes[$t->s->value], $nodes[$t->o->value]) && ! in_array($t->p->value, $skip, true)) {
                $edges[] = [
                    'from' => Vocab::local($t->s->value),
                    'to' => Vocab::local($t->o->value),
                    'label' => $g->label($t->p),
                    'inferred' => $g->store->isInferred($t),
                ];
            }
        }

        return ['nodes' => array_values($nodes), 'edges' => $edges];
    }
}
