<x-layout>
  <h2>Available Cars</h2>

  <ul class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($ninjas as $ninja)
      <li>
        <x-card :highlight="$ninja['skill'] > 100000000" href="{{route('ninjas.show', $ninja->id )}}">
          <div>
            <h3 class="text-lg font-semibold">{{ $ninja->name }}</h3>
            <p class="text-sm">Price: {{ number_format($ninja->skill,0,',','.') }}</p>
            <p class="text-xs mt-1">{{ $ninja->dojo->name }}</p>
          </div>
        </x-card>
      </li>
    @endforeach
  </ul>

  <div class="mt-6">
    {{ $ninjas->links() }}
  </div>

</x-layout>
