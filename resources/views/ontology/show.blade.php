<x-layout :title="$g->label($iri)">
  <p class="text-sm"><a class="link" href="{{ route('ontology') }}">Ontology</a> / {{ $kind }}</p>
  <div class="mt-1 flex flex-wrap items-center gap-3">
    <h1>{{ $g->label($iri) }}</h1>
    <span class="badge badge-gray">{{ $kind }}</span>
  </div>
  <p class="mt-1 break-all font-mono text-xs text-stone-500">{{ $iri }}</p>
  @if ($g->comment($iri)) <p class="mt-3 max-w-3xl text-sm text-stone-700">{{ $g->comment($iri) }}</p> @endif

  @if ($kind === 'class')
    <div class="mt-6 grid gap-6 md:grid-cols-2">
      <div class="card">
        <h2>Individuals ({{ count($instances) }})</h2>
        @if ($instances)
          <ul class="mt-3 space-y-1 text-sm">
            @foreach ($instances as $i)
              <li class="flex items-center gap-2">
                <a class="link" href="{{ route('ontology.show', \App\Knowledge\Vocab::local($i)) }}">{{ $g->label($i) }}</a>
                @unless (in_array($i, $direct, true)) <span class="badge badge-violet">inferred</span> @endunless
              </li>
            @endforeach
          </ul>
        @else
          <p class="mt-2 text-sm text-stone-500">None at the moment.</p>
        @endif
      </div>
      <div class="card">
        <h2>Subclasses</h2>
        @forelse ($subclasses as $c)
          <p class="mt-2 text-sm"><a class="link" href="{{ route('ontology.show', \App\Knowledge\Vocab::local($c)) }}">{{ $g->label($c) }}</a></p>
        @empty
          <p class="mt-2 text-sm text-stone-500">None.</p>
        @endforelse
      </div>
    </div>
  @endif

  @if ($propertyInfo)
    <div class="card mt-6 text-sm">
      <dl class="grid grid-cols-[8rem_1fr] gap-y-2">
        <dt class="text-stone-500">Domain</dt><dd>{{ implode(', ', array_map(fn ($i) => $g->label($i), $propertyInfo['domain'])) ?: '–' }}</dd>
        <dt class="text-stone-500">Range</dt><dd>{{ implode(', ', array_map(fn ($i) => str_starts_with($i, \App\Knowledge\Vocab::XSD) ? \App\Knowledge\Datatypes::name($i) : $g->label($i), $propertyInfo['range'])) ?: '–' }}</dd>
        <dt class="text-stone-500">Inverse</dt><dd>{{ implode(', ', array_map(fn ($i) => $g->label($i), $propertyInfo['inverse'])) ?: '–' }}</dd>
        <dt class="text-stone-500">Characteristics</dt><dd>{{ implode(', ', $propertyInfo['characteristics']) ?: '–' }}</dd>
      </dl>
    </div>
  @endif

  <div class="card mt-6 !p-0 overflow-hidden">
    <h2 class="p-5 pb-3">Statements about {{ $g->label($iri) }}</h2>
    <table class="table-base">
      <thead><tr><th>Property</th><th>Value</th><th>Where from</th></tr></thead>
      <tbody>
        @foreach ($facts as $f)
          <tr>
            <td class="whitespace-nowrap text-stone-600">{{ $g->predicateText($f['triple']->p) }}</td>
            <td><x-term :t="$f['triple']->o" :g="$g" /></td>
            <td>
              @if ($f['inferred'])
                <span class="badge badge-violet">inferred</span>
              @else
                <span class="badge badge-gray">{{ $f['source'] === 'ontology' ? 'ontology file' : ($f['source'] ?? 'asserted') }}</span>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if ($incoming)
    <div class="card mt-6 !p-0 overflow-hidden">
      <h2 class="p-5 pb-3">Mentioned by</h2>
      <table class="table-base">
        <tbody>
          @foreach ($incoming as $f)
            <tr>
              <td class="w-1/3"><x-term :t="$f['triple']->s" :g="$g" /></td>
              <td class="text-stone-600">{{ $g->predicateText($f['triple']->p) }}</td>
              <td class="text-right">@if ($f['inferred']) <span class="badge badge-violet">inferred</span> @endif</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</x-layout>
