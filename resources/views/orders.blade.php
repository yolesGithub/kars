<x-layout title="Receipts">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1>Receipts</h1>
      <p class="mt-1 text-sm text-stone-600">Each receipt becomes an individual in the knowledge base. The rules turn its items into "student orders item" facts, which make students active customers and items popular.</p>
    </div>
    <a href="{{ route('manage') }}" class="btn">Top up, restock, reset</a>
  </div>

  <div class="mt-5 space-y-3">
    @forelse ($receipts as $r)
      <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <p class="font-semibold"><a class="link" href="{{ route('ontology.show', 'Receipt_' . $r['model']->code) }}">Receipt {{ $r['model']->code }}</a>
            <span class="font-normal text-stone-500">· {{ $r['model']->created_at->format('d M Y H:i') }}</span></p>
          <p class="font-semibold">{{ App\Services\Canteen::idr($r['model']->total) }}</p>
        </div>
        <p class="mt-1 text-sm text-stone-600">{{ $r['student'] }}, served by {{ $r['staff'] }}</p>
        <ul class="mt-2 text-sm">
          @foreach ($r['lines'] as $l)
            <li class="flex justify-between border-t border-stone-100 py-1"><span>{{ $l['qty'] }} × {{ $l['name'] }}</span><span class="tabular-nums text-stone-600">{{ App\Services\Canteen::idr($l['qty'] * $l['price']) }}</span></li>
          @endforeach
        </ul>
      </div>
    @empty
      <div class="card text-sm text-stone-600">No receipts yet. <a class="link" href="{{ route('menu') }}">Place an order</a> and it shows up here.</div>
    @endforelse
  </div>

  @if ($ledger->count())
    <h2 class="mb-3 mt-8">Latest stock and wallet changes</h2>
    <div class="card !p-0 overflow-hidden">
      <table class="table-base">
        <thead><tr><th>When</th><th>What</th><th>Change</th><th>Reason</th></tr></thead>
        <tbody>
          @foreach ($ledger as $entry)
            <tr>
              <td class="whitespace-nowrap text-stone-500">{{ $entry->created_at->format('d M H:i') }}</td>
              <td>{{ $g->label(App\Knowledge\Vocab::ns($entry->subject)) }} <span class="text-stone-500">({{ $entry->property === 'amount' ? 'wallet' : 'stock' }})</span></td>
              <td class="tabular-nums {{ $entry->delta < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $entry->delta > 0 ? '+' : '' }}{{ number_format($entry->delta, 0, ',', '.') }}</td>
              <td class="text-stone-600">{{ $entry->reason }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</x-layout>
