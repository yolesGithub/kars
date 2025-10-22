<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kars</title>

  @vite('resources/css/app.css')
</head>
<body class="text-center px-8 py-12">
  <h1>Welcome to the Kars Center</h1>
  <p>Click the button to view the car listings.</p>
  
  <a href="/ninjas" class="btn mt-4 inline-block">
    Find Cars!
  </a>
</body>
</html>