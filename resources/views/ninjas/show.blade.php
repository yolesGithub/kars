<x-layout>
  <h2>{{ $ninja->name }}</h2>

  <div class="bg-gray-200 p-4 rounded max-w-2xl">
    @if($ninja->image)
      <div class="mb-4">
        <img src="{{ asset('storage/' . $ninja->image) }}" alt="{{ $ninja->name }}" class="max-w-full h-auto rounded" />
      </div>
    @endif

    <p><strong>Price:</strong> {{ number_format($ninja->skill, 0, ',', '.') }} </p>
    <p><strong>Description:</strong></p>
    <p>{{ $ninja->bio }}</p>
    <p><strong>Company:</strong> {{ $ninja->dojo->name }}</p>

    <div class="my-4">
      <button id="contactBtn" class="btn">Contact Seller</button>
      <div id="contactInfo" style="display:none;" class="mt-2 p-2 bg-white rounded shadow"></div>
    </div>
  </div>

  <form action="{{ route('ninjas.destroy', $ninja->id) }}" method="POST" class="mt-4">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn">Delete Listing</button>
  </form>

  <script>
    document.getElementById('contactBtn').addEventListener('click', function(){
      const info = document.getElementById('contactInfo');
      if (info.style.display === 'none') {
        // random phone OR email
        if (Math.random() < 0.5) {
          // random phone-like number
          const phone = '+62' + Math.floor(8000000000 + Math.random()*9000000000);
          info.innerText = 'Seller phone: ' + phone;
        } else {
          const user = Math.random().toString(36).substring(2,9);
          info.innerText = 'Seller email: ' + user + '@example.com';
        }
        info.style.display = 'block';
        this.innerText = 'Hide Contact';
      } else {
        info.style.display = 'none';
        this.innerText = 'Contact Seller';
      }
    });
  </script>

</x-layout>
