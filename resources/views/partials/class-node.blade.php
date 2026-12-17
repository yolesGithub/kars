@php
  $all = count($g->instances($class));
  $direct = count($g->directInstances($class));
  $subs = $g->directSubclasses($class);
  $comment = $g->comment($class);
@endphp
<li>
  <div class="flex flex-wrap items-baseline gap-x-2 py-1">
    <a class="link" href="{{ route('ontology.show', \App\Knowledge\Vocab::local($class)) }}">{{ $g->label($class) }}</a>
    <span class="text-xs text-stone-500">{{ $all }} {{ $all === 1 ? 'individual' : 'individuals' }}@if ($all !== $direct && $direct > 0), {{ $direct }} asserted @endif</span>
    @if ($comment) <span class="text-xs text-stone-400">{{ $comment }}</span> @endif
  </div>
  @if ($subs)
    <ul class="ml-4 border-l border-stone-200 pl-4">
      @foreach ($subs as $sub)
        @include('partials.class-node', ['class' => $sub, 'g' => $g])
      @endforeach
    </ul>
  @endif
</li>
