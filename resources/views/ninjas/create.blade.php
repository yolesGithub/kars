<x-layout>
  <h2>Create a Car Listing</h2>

  <form action="{{ route('ninjas.store') }}" method="POST" enctype="multipart/form-data" class="max-w-lg">
    @csrf

    <label class="block mt-3">Car Name</label>
    <input type="text" name="name" value="{{ old('name') }}" class="input" />

    <label class="block mt-3">Price (IDR)</label>
    <input type="number" name="skill" value="{{ old('skill') }}" class="input" />

    <label class="block mt-3">Description</label>
    <textarea name="bio" class="input">{{ old('bio') }}</textarea>

    <label class="block mt-3">Picture of the Car</label>
    <input type="file" name="image" accept="image/*" class="input" />

    <label class="block mt-3">Company (Select Dojo)</label>
    <select name="dojo_id" class="input">
      @foreach($dojos as $dojo)
        <option value="{{ $dojo->id }}" {{ old('dojo_id') == $dojo->id ? 'selected' : '' }}>{{ $dojo->name }}</option>
      @endforeach
    </select>

    <button type="submit" class="btn mt-4">Create Listing</button>

    @if ($errors->any())
      <ul class="px-4 py-2 bg-red-100 mt-3">
        @foreach ($errors->all() as $error)
          <li class="my-2 text-red-500">{{ $error }}</li>
        @endforeach
      </ul>
    @endif

  </form>
</x-layout>
