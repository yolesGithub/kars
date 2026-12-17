@props(['title' => null])
@php
  $nav = [
    ['menu', 'Menu & order'],
    ['advisor', 'Meal advisor'],
    ['orders', 'Receipts'],
    ['manage', 'Stock & wallets'],
    ['ontology', 'Ontology'],
  ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $title ? $title . ' · ' : '' }}Campus Canteen KBS</title>
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
  <header class="border-b border-stone-200 bg-white">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
      <a href="{{ route('home') }}" class="flex items-center gap-2 text-stone-900">
        <span class="grid size-8 place-items-center rounded-lg bg-brand-600 text-sm font-bold text-white">CC</span>
        <span class="font-semibold">Campus Canteen <span class="font-normal text-stone-500">KBS</span></span>
      </a>

      <nav class="flex flex-wrap items-center gap-1" aria-label="Main">
        @foreach ($nav as [$route, $text])
          <a href="{{ route($route) }}" @class(['nav-link', 'nav-link-active' => request()->routeIs($route . '*')])>{{ $text }}</a>
        @endforeach
      </nav>

      <div class="ml-auto flex items-center gap-3">
        @unless ($consistent)
          <span class="badge badge-red" title="Ordering is blocked until the ontology file is fixed">Knowledge base inconsistent</span>
        @endunless
        @if ($currentStudent)
          <form method="POST" action="{{ route('acting-as') }}" class="flex items-center gap-2">
            @csrf
            <label for="acting-as" class="text-xs text-stone-500">Ordering as</label>
            <select id="acting-as" name="student" class="input !w-auto !py-1" onchange="this.form.submit()">
              @foreach ($students as $s)
                <option value="{{ $s['local'] }}" @selected($s['local'] === $currentStudent['local'])>{{ $s['name'] }} ({{ App\Services\Canteen::idr($s['balance']) }})</option>
              @endforeach
            </select>
            <noscript><button class="btn">Switch</button></noscript>
          </form>
        @endif
      </div>
    </div>
  </header>

  @if (session('success') || session('error') || session('order_errors'))
    <div class="mx-auto mt-4 max-w-6xl space-y-2 px-4">
      @if (session('success'))
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('success') }}</div>
      @endif
      @if (session('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ session('error') }}</div>
      @endif
      @if (session('order_errors'))
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
          <p class="font-semibold">The order was not placed.</p>
          <ul class="mt-1 list-disc space-y-0.5 pl-5">
            @foreach (session('order_errors') as $e)
              <li>{{ $e }}</li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>
  @endif

  <main class="mx-auto max-w-6xl px-4 py-6">
    {{ $slot }}
  </main>

  <footer class="mx-auto max-w-6xl px-4 pb-8 text-xs text-stone-500">
    Knowledge representation: OWL ontology (RDF/XML) and forward-chaining rules · Reasoning in PHP · Laravel {{ app()->version() }}
  </footer>
</body>
</html>
