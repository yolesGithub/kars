<x-layout title="Rules & reasoning">
  <h1>Rules & reasoning</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">
    The reasoner repeats two steps until nothing new follows: apply the built-in RDFS/OWL axioms (class hierarchy, domain and range, inverse properties)
    and fire the rules below. It stopped after <strong>{{ $g->stats['rounds'] }} rounds</strong> with <strong>{{ $g->stats['inferred'] }}</strong> inferred facts.
  </p>

  <section class="mt-6 space-y-3">
    <h2>Rules <span class="text-sm font-normal text-stone-500">(resources/knowledge/rules.rules)</span></h2>
    @foreach ($rules as $rule)
      <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="font-semibold text-stone-900">{{ $rule->name }}</p>
          <a class="link text-sm" href="{{ route('rules', ['by' => $rule->name]) }}#derived">{{ $byRule[$rule->name] ?? 0 }} facts derived</a>
        </div>
        @if ($rule->comment) <p class="mt-1 text-sm text-stone-600">{{ $rule->comment }}</p> @endif
        <pre class="mt-2 overflow-x-auto rounded-lg bg-stone-900 p-3 text-stone-100">{{ $rule->text }}</pre>
      </div>
    @endforeach
  </section>

  <section class="mt-8">
    <h2>Axioms applied</h2>
    <div class="card mt-3 !p-0 overflow-hidden">
      <table class="table-base">
        <thead><tr><th>Name</th><th>Meaning</th><th class="text-right">Facts</th></tr></thead>
        <tbody>
          @foreach ([
            'rdfs11' => 'A subclass of a subclass is a subclass.',
            'rdfs9' => 'An instance of a class is an instance of all its superclasses.',
            'rdfs2' => 'The domain of a property gives the subject a type.',
            'rdfs3' => 'The range of a property gives the object a type.',
            'rdfs7' => 'A statement about a sub-property also holds for its super-property.',
            'inverseOf' => 'If p is the inverse of q and x p y holds, then y q x holds.',
            'symmetric' => 'Symmetric properties hold in both directions.',
            'transitive' => 'Transitive properties chain.',
            'equivalentClass' => 'Equivalent classes are subclasses of each other.',
          ] as $name => $text)
            <tr>
              <td class="font-mono text-xs">{{ $name }}</td>
              <td>{{ $text }}</td>
              <td class="text-right tabular-nums">
                @if (($byRule[$name] ?? 0) > 0) <a class="link" href="{{ route('rules', ['by' => $name, 'schema' => 1]) }}#derived">{{ $byRule[$name] }}</a> @else 0 @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <section id="derived" class="mt-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2>Derived facts @if ($filter !== '') <span class="text-sm font-normal text-stone-500">from {{ $filter }}</span> @endif</h2>
      <div class="flex gap-2 text-sm">
        @if ($filter !== '') <a class="btn" href="{{ route('rules') }}#derived">Show all</a> @endif
        <a class="btn" href="{{ route('rules', array_filter(['by' => $filter, 'schema' => $showSchema ? null : 1])) }}#derived">{{ $showSchema ? 'Hide' : 'Show' }} class hierarchy closure</a>
      </div>
    </div>
    <div class="card mt-3 !p-0 overflow-hidden">
      <table class="table-base">
        <thead><tr><th>Fact</th><th>Derived by</th><th></th></tr></thead>
        <tbody>
          @forelse (array_slice($inferred, 0, 300) as $t)
            @php($j = $g->store->justification($t))
            <tr>
              <td>{{ $g->describe($t) }}</td>
              <td><span @class(['badge', 'badge-violet' => $j->kind === 'rule', 'badge-gray' => $j->kind !== 'rule'])>{{ $j->name }}</span></td>
              <td class="text-right"><a class="link" href="{{ route('explain', ['key' => $t->key()]) }}">Why?</a></td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-stone-500">Nothing was derived.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if (count($inferred) > 300) <p class="mt-2 text-xs text-stone-500">Showing the first 300 of {{ count($inferred) }} facts.</p> @endif
  </section>
</x-layout>
