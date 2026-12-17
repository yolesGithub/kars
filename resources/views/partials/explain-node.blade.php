<li class="mt-2">
  <div @class(['rounded-lg border px-3 py-2 text-sm', 'border-violet-200 bg-violet-50' => $node['inferred'], 'border-stone-200 bg-white' => ! $node['inferred']])>
    <p class="font-medium text-stone-900">{{ $node['text'] }}</p>
    @if ($node['inferred'])
      <p class="mt-0.5 text-xs text-violet-800">
        <span class="badge badge-violet">{{ $node['kind'] === 'rule' ? 'rule' : 'axiom' }} {{ $node['name'] }}</span>
        {{ $node['description'] }}
      </p>
    @else
      <p class="mt-0.5 text-xs text-stone-500">Given: {{ $node['source'] === 'ontology' ? 'stated in the ontology file' : 'recorded by the application (' . ($node['source'] ?? 'asserted') . ')' }}</p>
    @endif
  </div>
  @if ($node['children'])
    <ul class="ml-5 border-l-2 border-violet-200 pl-4">
      @foreach ($node['children'] as $child)
        @include('partials.explain-node', ['node' => $child])
      @endforeach
    </ul>
  @endif
</li>
