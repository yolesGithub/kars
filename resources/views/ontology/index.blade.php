<x-layout title="Ontology">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1>Ontology</h1>
      <p class="mt-1 max-w-3xl text-sm text-stone-600">
        The knowledge representation loaded from <code>resources/knowledge/canteen.rdf</code>. Open the same file in Protégé to edit it, then reload this page.
        Counts include what the reasoner inferred, for example a noodle dish is also food and an item.
      </p>
    </div>
    <nav class="flex gap-1 text-sm" aria-label="Sections">
      <a class="nav-link" href="#graph">Graph</a><a class="nav-link" href="#classes">Classes</a><a class="nav-link" href="#properties">Properties</a><a class="nav-link" href="#individuals">Individuals</a>
    </nav>
  </div>

  <section id="graph" class="card mt-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2>Knowledge graph</h2>
      <label class="flex items-center gap-2 text-sm text-stone-600">
        <input type="checkbox" id="kg-inferred"> Show inferred links (dashed)
      </label>
    </div>
    <p class="mt-1 text-xs text-stone-500">Nodes are individuals, arrows are object properties. Drag a node to move it, click a node to open it.</p>
    <div id="kg" data-base="{{ url('/ontology') }}" class="mt-3 h-[520px] w-full overflow-hidden rounded-lg border border-stone-200 bg-stone-50" role="group" aria-label="Knowledge graph of the canteen"></div>
    <div id="kg-legend" class="mt-3 flex flex-wrap gap-2 text-xs"></div>
    <script type="application/json" id="kg-data">@json($graphData)</script>
  </section>

  <section id="classes" class="card mt-6">
    <h2>Class hierarchy</h2>
    <ul class="mt-3">
      @foreach ($g->rootClasses() as $root)
        @include('partials.class-node', ['class' => $root, 'g' => $g])
      @endforeach
    </ul>
  </section>

  <section id="properties" class="mt-6 grid gap-6 lg:grid-cols-2">
    @foreach ([['Object properties', $g->objectProperties()], ['Data properties', $g->dataProperties()]] as [$title, $props])
      <div class="card !p-0 overflow-hidden">
        <h2 class="p-5 pb-3">{{ $title }}</h2>
        <table class="table-base">
          <thead><tr><th>Property</th><th>Domain</th><th>Range</th><th></th></tr></thead>
          <tbody>
            @foreach ($props as $p)
              @php $info = $g->propertyInfo($p); @endphp
              <tr>
                <td><a class="link" href="{{ route('ontology.show', \App\Knowledge\Vocab::local($p)) }}">{{ $g->label($p) }}</a>
                  @if ($info['inverse']) <span class="block text-xs text-stone-500">inverse: {{ implode(', ', array_map(fn ($i) => $g->label($i), $info['inverse'])) }}</span> @endif</td>
                <td>{{ implode(', ', array_map(fn ($i) => $g->label($i), $info['domain'])) ?: '–' }}</td>
                <td>{{ implode(', ', array_map(fn ($i) => str_starts_with($i, \App\Knowledge\Vocab::XSD) ? \App\Knowledge\Datatypes::name($i) : $g->label($i), $info['range'])) ?: '–' }}</td>
                <td class="space-x-1">@foreach ($info['characteristics'] as $c) <span @class(['badge', 'badge-amber' => $c === 'deprecated', 'badge-gray' => $c !== 'deprecated'])>{{ $c }}</span> @endforeach</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endforeach
  </section>

  <section id="individuals" class="card mt-6 !p-0 overflow-hidden">
    <h2 class="p-5 pb-3">Individuals</h2>
    <table class="table-base">
      <thead><tr><th>Name</th><th>Asserted type</th><th>Inferred types</th></tr></thead>
      <tbody>
        @foreach ($g->individuals() as $i)
          @php
            $asserted = []; $inferred = [];
            foreach ($g->store->match(\App\Knowledge\Term::iri($i), \App\Knowledge\Term::iri(\App\Knowledge\Vocab::TYPE)) as $t) {
              if (str_starts_with($t->o->value, \App\Knowledge\Vocab::OWL)) continue;
              if ($g->store->isInferred($t)) $inferred[] = $t; else $asserted[] = $t;
            }
          @endphp
          <tr>
            <td class="font-medium"><a class="link" href="{{ route('ontology.show', \App\Knowledge\Vocab::local($i)) }}">{{ $g->label($i) }}</a></td>
            <td>@foreach ($asserted as $t) <x-term :t="$t->o" :g="$g" /> @endforeach</td>
            <td class="space-x-1">
              @foreach ($inferred as $t)
                <span class="badge badge-violet" title="Inferred by the reasoner">{{ $g->label($t->o) }}</span>
              @endforeach
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </section>
</x-layout>
