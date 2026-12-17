<x-layout title="Home">
  <section class="rounded-2xl bg-gradient-to-br from-brand-50 to-white p-8 ring-1 ring-brand-100">
    <p class="text-sm font-semibold uppercase tracking-wide text-brand-700">Knowledge-Based Systems project</p>
    <h1 class="mt-1 text-3xl">Campus Canteen</h1>
    <p class="mt-3 max-w-3xl text-stone-700">
      A canteen ordering system whose decisions come from a knowledge base instead of hard-coded <code>if</code> statements.
      The menu, people, wallets and stock are modelled in an <strong>OWL ontology</strong> (RDF/XML, can be opened in Protégé), and a
      <strong>forward-chaining rule engine</strong> reasons over it: what is in stock, what is running low, what a student can afford,
      what is popular.
    </p>
    <div class="mt-5 flex flex-wrap gap-3">
      <a href="{{ route('menu') }}" class="btn btn-primary">Order something</a>
      <a href="{{ route('ontology') }}" class="btn">Explore the ontology</a>
      <a href="{{ route('advisor') }}" class="btn">Ask the meal advisor</a>
    </div>
  </section>

  <section class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
    @foreach ([
      ['Classes', $stats['classes']],
      ['Properties', $stats['properties']],
      ['Individuals', $stats['individuals']],
      ['Asserted facts', $stats['asserted']],
      ['Inferred facts', $stats['inferred']],
      ['Rules', $stats['rules']],
    ] as [$name, $value])
      <div class="card !p-4">
        <p class="text-2xl font-bold text-stone-900">{{ $value }}</p>
        <p class="text-xs text-stone-500">{{ $name }}</p>
      </div>
    @endforeach
  </section>

  <section class="mt-10">
    <h2>How the system works</h2>
    <ol class="mt-4 grid gap-3 md:grid-cols-4">
      @foreach ([
        ['1. Knowledge', 'canteen.rdf is the ontology: classes, properties, rules of the domain and the starting data. Edit it in Protégé.'],
        ['2. Load', 'A parser reads the RDF/XML into triples. Receipts and stock changes from the database are added as more triples.'],
        ['3. Reason', 'The reasoner applies RDFS/OWL axioms and the rules in rules.rules until nothing new follows, and notes why each fact holds.'],
        ['4. Use', 'The pages read the conclusions: menu status, who can order what, and meal advice.'],
      ] as [$title, $text])
        <li class="card !p-4">
          <p class="font-semibold text-stone-900">{{ $title }}</p>
          <p class="mt-1 text-sm text-stone-600">{{ $text }}</p>
        </li>
      @endforeach
    </ol>
  </section>

  <section class="mt-10">
    <div class="card">
      <h2>Right now on the menu</h2>
      <ul class="mt-3 divide-y divide-stone-100">
        @foreach ($menu as $item)
          <li class="flex items-center justify-between gap-3 py-2 text-sm">
            <a class="link" href="{{ route('ontology.show', $item['local']) }}">{{ $item['name'] }}</a>
            <span class="flex items-center gap-2">
              @if ($item['status'] === 'sold_out') <span class="badge badge-red">Sold out</span>
              @elseif ($item['status'] === 'low') <span class="badge badge-amber">Low stock</span>
              @else <span class="badge badge-green">Available</span> @endif
              @if ($item['popular']) <span class="badge badge-violet">Popular</span> @endif
              <span class="w-24 text-right tabular-nums text-stone-600">{{ App\Services\Canteen::idr($item['price'] ?? 0) }}</span>
            </span>
          </li>
        @endforeach
      </ul>
      <p class="mt-3 text-xs text-stone-500">These status badges are not stored anywhere. They are inferred from the stock quantity by the rules.</p>
    </div>
  </section>
</x-layout>
