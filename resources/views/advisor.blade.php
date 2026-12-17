<x-layout title="Meal advisor">
  <h1>Meal advisor</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">
    Pick a budget and the advisor proposes a food and a drink. It only combines items the rules marked as available, and it explains why the others are left out.
  </p>

  @if (! $student || ! $plan)
    <p class="mt-6 text-sm text-stone-600">There is no student in the ontology.</p>
  @else
    <form method="GET" class="card mt-5 flex flex-wrap items-end gap-4">
      <div>
        <p class="label">Student</p>
        <p class="text-sm font-medium">{{ $student['name'] }} <span class="text-stone-500">(wallet {{ App\Services\Canteen::idr($student['balance']) }})</span></p>
      </div>
      <div>
        <label class="label" for="budget">Budget in rupiah</label>
        <input class="input !w-48" id="budget" type="number" name="budget" min="0" step="500" value="{{ $budgetInput }}" placeholder="{{ $student['balance'] }}">
      </div>
      <button class="btn btn-primary" type="submit">Suggest</button>
      @if ($budgetInput !== null && $budgetInput !== '') <a class="btn" href="{{ route('advisor') }}">Use the wallet</a> @endif
    </form>

    <p class="mt-5 text-sm text-stone-700">Budget: <strong>{{ App\Services\Canteen::idr($plan['budget']) }}</strong>
      @if ($plan['budget'] > $plan['balance']) <span class="text-amber-700">(more than the wallet holds, so you would need to top up first)</span> @endif
    </p>

    <h2 class="mb-3 mt-6">Meals within budget</h2>
    @if ($plan['meals'])
      <div class="grid gap-3 md:grid-cols-2">
        @foreach (array_slice($plan['meals'], 0, 12) as $meal)
          <div class="card">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <p class="font-semibold text-stone-900">
                <a class="link" href="{{ route('ontology.show', $meal['food']['local']) }}">{{ $meal['food']['name'] }}</a>
                +
                <a class="link" href="{{ route('ontology.show', $meal['drink']['local']) }}">{{ $meal['drink']['name'] }}</a>
              </p>
              <p class="font-semibold">{{ App\Services\Canteen::idr($meal['total']) }}</p>
            </div>
            <div class="mt-2 flex flex-wrap gap-1.5">
              @foreach ($meal['tags'] as $tag) <span class="badge badge-blue">{{ $tag }}</span> @endforeach
              @foreach ($meal['notes'] as $note) <span class="badge badge-amber">{{ $note }}</span> @endforeach
            </div>
            <p class="mt-2 text-xs text-stone-500">{{ App\Services\Canteen::idr($meal['left']) }} left afterwards</p>
          </div>
        @endforeach
      </div>
      @if (count($plan['meals']) > 12) <p class="mt-2 text-xs text-stone-500">Showing 12 of {{ count($plan['meals']) }} combinations.</p> @endif
    @else
      <div class="card text-sm text-stone-700">
        No food and drink fit into {{ App\Services\Canteen::idr($plan['budget']) }}.
        @if ($plan['singles']) A single item still works: @foreach ($plan['singles'] as $s) <span class="badge badge-gray">{{ $s['name'] }}</span> @endforeach @endif
      </div>
    @endif

    @if ($plan['blocked'])
      <h2 class="mb-3 mt-8">Left out, and why</h2>
      <div class="card !p-0">
        <table class="table-base">
          <tbody>
            @foreach ($plan['blocked'] as $b)
              <tr>
                <td class="w-48 font-medium"><a class="link" href="{{ route('ontology.show', $b['item']['local']) }}">{{ $b['item']['name'] }}</a></td>
                <td class="text-stone-600">{{ implode(' ', $b['reasons']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  @endif
</x-layout>
