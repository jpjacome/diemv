<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · DIEM V</title>
@hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
@vite(['resources/css/page.css'])
</head>
<body>
<header class="page-top">
  <a class="page-logo" href="{{ route('home') }}">DIEM V</a>
  <a class="page-back" href="{{ route('home') }}">← Volver a la construcción</a>
</header>
<main class="page">
  @yield('content')
</main>
</body>
</html>
