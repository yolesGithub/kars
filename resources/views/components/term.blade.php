@props(['t', 'g'])
@if ($t->isLiteral())
  <span class="font-mono text-stone-700">{{ $t->value }}</span>
@elseif ($t->isIri() && str_starts_with($t->value, \App\Knowledge\Vocab::NS))
  <a href="{{ route('ontology.show', \App\Knowledge\Vocab::local($t->value)) }}" class="link">{{ $g->label($t) }}</a>
@else
  <span class="text-stone-700">{{ $g->label($t) }}</span>
@endif
