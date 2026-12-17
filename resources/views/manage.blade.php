<x-layout title="Manage">
  <h1>Counter tasks</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">Changes are recorded in the database. The ontology file stays untouched, so you can always return to the starting data.</p>

  <div class="mt-5 grid gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('manage.top-up') }}" class="card space-y-3">
      @csrf
      <h2>Top up a wallet</h2>
      <div><label class="label" for="top-student">Student</label>
        <select id="top-student" name="student" class="input">@foreach ($students as $s) <option value="{{ $s['local'] }}">{{ $s['name'] }} ({{ App\Services\Canteen::idr($s['balance']) }})</option> @endforeach</select></div>
      <div><label class="label" for="top-amount">Amount in rupiah</label><input id="top-amount" type="number" name="amount" min="1000" step="1000" value="20000" class="input" required></div>
      <button class="btn btn-primary" type="submit">Top up</button>
    </form>

    <form method="POST" action="{{ route('manage.restock') }}" class="card space-y-3">
      @csrf
      <h2>Restock an item</h2>
      <div><label class="label" for="stock-item">Item</label>
        <select id="stock-item" name="item" class="input">@foreach ($menu as $i) <option value="{{ $i['local'] }}">{{ $i['name'] }} ({{ $i['stock'] }} in stock)</option> @endforeach</select></div>
      <div><label class="label" for="stock-qty">Units to add</label><input id="stock-qty" type="number" name="quantity" min="1" max="200" value="10" class="input" required></div>
      <button class="btn btn-primary" type="submit">Restock</button>
    </form>
  </div>

  <form method="POST" action="{{ route('manage.reset') }}" class="card mt-6 flex flex-wrap items-center justify-between gap-3" onsubmit="return confirm('Remove all receipts, top-ups and restocks?')">
    @csrf
    <div>
      <h2>Reset the demo</h2>
      <p class="text-sm text-stone-600">Deletes all receipts, top-ups and restocks. Stock and wallets return to the values in the ontology file.</p>
    </div>
    <button class="btn btn-danger" type="submit">Reset</button>
  </form>
</x-layout>
