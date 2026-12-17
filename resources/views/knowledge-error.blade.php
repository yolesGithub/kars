<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Knowledge base error</title>
@vite(['resources/css/app.css'])</head>
<body class="grid min-h-screen place-items-center p-6">
  <div class="card max-w-xl">
    <h1>The knowledge base could not be loaded</h1>
    <p class="mt-3 text-sm text-stone-700">{{ $message }}</p>
    <p class="mt-3 text-sm text-stone-500">Fix <code>resources/knowledge/canteen.rdf</code> or <code>resources/knowledge/rules.rules</code> and reload this page.</p>
  </div>
</body>
</html>
