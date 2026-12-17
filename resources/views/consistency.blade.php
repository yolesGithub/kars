<x-layout title="Consistency">
  <h1>Consistency check</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">
    A knowledge base is <em>inconsistent</em> when it contradicts itself, for example when something belongs to two disjoint classes.
    The checker runs after every reasoning pass. While it reports errors, ordering is blocked.
  </p>

  <div @class(['mt-5 rounded-xl border p-5', 'border-emerald-200 bg-emerald-50' => $g->isConsistent(), 'border-red-200 bg-red-50' => ! $g->isConsistent()])>
    <p @class(['font-semibold', 'text-emerald-900' => $g->isConsistent(), 'text-red-900' => ! $g->isConsistent()])>
      {{ $g->isConsistent() ? 'The knowledge base is consistent.' : count($g->errors()) . ' error(s) found.' }}
      <span class="font-normal">{{ count($g->warnings()) }} warning(s).</span>
    </p>
    <p class="mt-1 text-sm text-stone-700">Checked: disjoint classes, disjoint properties, functional properties, datatype ranges and canteen integrity rules (price and stock values).</p>
  </div>

  @if ($g->issues)
    <div class="card mt-4 !p-0 overflow-hidden">
      <table class="table-base">
        <thead><tr><th></th><th>Check</th><th>Problem</th><th></th></tr></thead>
        <tbody>
          @foreach ($g->issues as $issue)
            <tr>
              <td><span @class(['badge', 'badge-red' => $issue['severity'] === 'error', 'badge-amber' => $issue['severity'] !== 'error'])>{{ $issue['severity'] }}</span></td>
              <td class="whitespace-nowrap text-stone-600">{{ $issue['category'] }}</td>
              <td>{{ $issue['message'] }}</td>
              <td class="whitespace-nowrap text-right">
                @foreach (array_slice($issue['evidence'], 0, 2) as $k) <a class="link" href="{{ route('explain', ['key' => $k]) }}">Why?</a> @endforeach
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif

  <section class="card mt-8">
    <h2>What-if tester</h2>
    <p class="mt-1 max-w-3xl text-sm text-stone-600">
      Add one imaginary fact and see whether the knowledge base would still be consistent. Nothing is saved.
    </p>
    <form method="GET" action="{{ route('consistency') }}#what-if" id="what-if" class="mt-4 grid gap-3 md:grid-cols-4">
      <div><label class="label" for="subject">Subject (name)</label><input class="input" id="subject" name="subject" value="{{ $input['subject'] ?? '' }}" placeholder="Nasi_Rames" required></div>
      <div><label class="label" for="predicate">Property</label><input class="input font-mono" id="predicate" name="predicate" value="{{ $input['predicate'] ?? '' }}" placeholder="rdf:type" required></div>
      <div><label class="label" for="object">Value</label><input class="input font-mono" id="object" name="object" value="{{ $input['object'] ?? '' }}" placeholder=":Drink" required></div>
      <div class="flex items-end"><button class="btn btn-primary w-full" type="submit">Check</button></div>
    </form>
    <p class="mt-3 text-xs text-stone-500">Value: <code>:Name</code>, a number or <code>"text"</code>.</p>
    <p class="mt-3 flex flex-wrap gap-2 text-sm">
      @foreach ($examples as $e)
        <a class="badge badge-gray hover:bg-stone-200" href="{{ route('consistency', ['subject' => $e['subject'], 'predicate' => $e['predicate'], 'object' => $e['object']]) }}#what-if">{{ $e['label'] }}</a>
      @endforeach
    </p>

    @if ($error)
      <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $error }}</div>
    @endif

    @if ($whatIf)
      <div class="mt-4 border-t border-stone-100 pt-4">
        <p class="text-sm text-stone-600">Imagined fact: <strong>{{ $whatIf['text'] }}</strong></p>
        @if (! $whatIf['newIssues'])
          <p class="mt-2 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-900">Still consistent. The reasoner derived {{ $whatIf['newInferred'] }} extra fact(s) from it.</p>
        @else
          <div class="mt-2 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-900">
            <p class="font-semibold">This would make the knowledge base inconsistent.</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
              @foreach ($whatIf['newIssues'] as $issue)
                <li>{{ $issue['message'] }}
                  @foreach (array_slice($issue['evidence'], 0, 2) as $k)
                    @if ($whatIf['graph']->store->get($k)) <span class="block text-xs text-red-800">because: {{ $whatIf['graph']->describe($whatIf['graph']->store->get($k)) }}@if($whatIf['graph']->store->isInferred($k)) (inferred)@endif</span> @endif
                  @endforeach
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    @endif
  </section>
</x-layout>
