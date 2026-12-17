<x-layout title="Explanation">
  <p class="text-sm"><a class="link" href="javascript:history.back()">&larr; Back</a></p>
  <h1 class="mt-1">Why does this hold?</h1>
  <p class="mt-1 max-w-3xl text-sm text-stone-600">
    Violet boxes were derived by the reasoner. Each one is justified by the boxes below it, down to facts that were given in the ontology or recorded by the application.
  </p>
  <ul class="mt-4 max-w-3xl">
    @include('partials.explain-node', ['node' => $tree])
  </ul>
</x-layout>
