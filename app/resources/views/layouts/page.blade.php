<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') · DIEM V</title>
@hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
@hasSection('description')
<meta name="description" content="@yield('description')">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:title" content="@yield('title') · DIEM V">
<meta property="og:description" content="@yield('description')">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('og.png') }}">
<meta property="og:locale" content="es_EC">
<meta name="twitter:card" content="summary_large_image">
@endif
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
@vite(['resources/css/page.css', 'resources/js/pages/main.js'])
</head>
<body class="@yield('body')">
<header class="page-top">
  <a class="page-logo" href="{{ route('home') }}">DIEM V</a>
  <a class="page-back" href="{{ route('home') }}@yield('back')">← Volver a la construcción</a>
</header>
<main class="page">
  @yield('content')
</main>
@isset($playlist)
  @include('partials.jukebox')
@endisset
</body>
</html>
