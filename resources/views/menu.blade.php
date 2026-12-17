<x-layout title="Menu & order">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1>Menu & order</h1>
      <p class="mt-1 text-sm text-stone-600">
        @if ($student)
          {{ $student['name'] }} has <strong>{{ App\Services\Canteen::idr($student['balance']) }}</strong> in the wallet.
          The reasoner decides per item whether {{ $student['name'] }} can order it.
        @else
          There is no student in the ontology.
        @endif
      </p>
    </div>
  </div>

  @if ($student)
  <form method="POST" action="{{ route('order') }}" class="mt-5" id="order-form" data-balance="{{ $student['balance'] }}">
    @csrf
    <input type="hidden" name="student" value="{{ $student['local'] }}">

    @foreach (['Food', 'Drink'] as $kind)
      <h2 class="mb-3 mt-6">{{ $kind === 'Food' ? 'Food' : 'Drinks' }}</h2>
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (array_filter($menu, fn ($i) => $i['kind'] === $kind) as $item)
          <div @class(['card flex flex-col gap-3', 'opacity-70' => ! $item['canOrder']])>
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="font-semibold text-stone-900">{{ $item['name'] }}</p>
                <p class="text-xs text-stone-500">{{ $item['category'] }} · {{ $item['id'] }}</p>
              </div>
              <p class="whitespace-nowrap font-semibold text-stone-900">{{ App\Services\Canteen::idr($item['price'] ?? 0) }}</p>
            </div>

            <div class="flex flex-wrap gap-1.5">
              @if ($item['status'] === 'sold_out') <span class="badge badge-red">Sold out</span>
              @elseif ($item['status'] === 'low') <span class="badge badge-amber">Only {{ $item['stock'] }} left</span>
              @else <span class="badge badge-green">{{ $item['stock'] }} in stock</span> @endif
              @if ($item['popular']) <span class="badge badge-violet">Popular</span> @endif
              @if ($item['canOrder']) <span class="badge badge-blue">{{ $student['name'] }} can order</span> @endif
            </div>

            @if (! $item['canOrder'])
              <ul class="space-y-1 text-xs text-red-800">
                @foreach ($item['reasons'] as $reason) <li>{{ $reason }}</li> @endforeach
              </ul>
            @endif

            <div class="mt-auto flex items-center justify-between gap-3 border-t border-stone-100 pt-3">
              <a class="text-xs link" href="{{ route('ontology.show', $item['local']) }}">Why? See the facts</a>
              <label class="flex items-center gap-2 text-sm">
                <span class="sr-only">Quantity of {{ $item['name'] }}</span>
                <input type="number" name="qty[{{ $item['local'] }}]" min="0" max="{{ $maxQuantity }}" value="{{ old('qty.' . $item['local'], 0) }}"
                       data-price="{{ $item['price'] }}" @disabled(! $item['canOrder']) class="input !w-20 !py-1 text-right qty">
              </label>
            </div>
          </div>
        @endforeach
      </div>
    @endforeach

    <div class="card mt-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <label class="label" for="staff">Served by</label>
        <select name="staff" id="staff" class="input !w-56">
          @foreach ($staff as $s)
            <option value="{{ $s['local'] }}" @selected(old('staff') === $s['local'])>{{ $s['name'] }} ({{ $s['id'] }})</option>
          @endforeach
        </select>
      </div>
      <div class="text-right">
        <p class="text-sm text-stone-500">Total</p>
        <p class="text-2xl font-bold text-stone-900" id="total">Rp 0</p>
        <p class="text-xs text-red-700" id="over" hidden>This is more than the wallet holds.</p>
      </div>
      <button class="btn btn-primary" type="submit">Place order</button>
    </div>
  </form>

  <script>
    (function () {
      const form = document.getElementById('order-form');
      if (!form) return;
      const fmt = n => 'Rp ' + n.toLocaleString('id-ID');
      const update = () => {
        let total = 0;
        form.querySelectorAll('input.qty').forEach(i => total += (parseInt(i.value) || 0) * parseInt(i.dataset.price));
        document.getElementById('total').textContent = fmt(total);
        document.getElementById('over').hidden = total <= parseInt(form.dataset.balance);
      };
      form.addEventListener('input', update);
      update();
    })();
  </script>
  @endif
</x-layout>
