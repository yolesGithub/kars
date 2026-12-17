<x-layout title="Query">
  <h1>Query console</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">
    Ask the knowledge base a question with triple patterns. Every <code>?variable</code> is a blank to fill in, and all patterns must match at the same time.
    This is the same notation as the body of a rule.
  </p>

  <form method="GET" class="card mt-5">
    <label class="label" for="q">Query</label>
    <textarea id="q" name="q" rows="3" class="input font-mono" placeholder="(?item rdf:type :Drink) (?item :itemPrice ?price) lessThan(?price 15000)">{{ $query }}</textarea>
    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
      <label class="flex items-center gap-2 text-sm text-stone-700">
        <input type="checkbox" name="inferred" value="1" @checked($includeInferred)> Include inferred facts
      </label>
      <button class="btn btn-primary" type="submit">Run query</button>
    </div>
  </form>

  @if ($error)
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $error }}</div>
  @endif

  @if ($result)
    <div class="card mt-4 !p-0 overflow-hidden">
      <div class="flex flex-wrap items-center justify-between gap-2 p-5 pb-3">
        <h2>{{ count($result['rows']) }} {{ count($result['rows']) === 1 ? 'answer' : 'answers' }}</h2>
        @if ($withoutInferred !== null && $withoutInferred !== count($result['rows']))
          <span class="badge badge-violet">Without reasoning: only {{ $withoutInferred }}</span>
        @endif
      </div>
      @if ($result['rows'])
        <table class="table-base">
          <thead><tr>@foreach ($result['variables'] as $v) <th>?{{ $v }}</th> @endforeach</tr></thead>
          <tbody>
            @foreach ($result['rows'] as $row)
              <tr>@foreach ($result['variables'] as $v) <td>@isset($row[$v]) <x-term :t="$row[$v]" :g="$g" /> @endisset</td> @endforeach</tr>
            @endforeach
          </tbody>
        </table>
      @else
        <p class="px-5 pb-5 text-sm text-stone-500">Nothing in the knowledge base matches this query.</p>
      @endif
    </div>
  @endif

  <div class="mt-8 grid gap-6 lg:grid-cols-2">
    <div class="card">
      <h2>Examples</h2>
      <ul class="mt-3 space-y-2 text-sm">
        @foreach ($examples as $title => $q)
          <li><a class="link" href="{{ route('query', ['q' => $q, 'inferred' => 1]) }}">{{ $title }}</a><code class="mt-0.5 block break-words text-xs text-stone-500">{{ $q }}</code></li>
        @endforeach
      </ul>
    </div>
    <div class="card text-sm text-stone-700">
      <h2>Syntax</h2>
      <ul class="mt-3 space-y-2">
        <li><code>(?x :itemPrice ?p)</code> a triple pattern: subject, property, value.</li>
        <li><code>:Name</code> is a name from the canteen ontology, <code>rdf:type</code>, <code>rdfs:label</code> and <code>owl:…</code> also work.</li>
        <li>Numbers are written plainly, text in "quotes".</li>
        <li><code>greaterThan lessThan greaterThanOrEqual lessThanOrEqual equal notEqual</code> compare two values.</li>
        <li><code>sum(?a ?b ?c)</code>, <code>difference</code> and <code>product</code> calculate ?c.</li>
      </ul>
    </div>
  </div>
</x-layout>
