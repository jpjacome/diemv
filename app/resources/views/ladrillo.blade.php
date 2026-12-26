@php
    $remaining = max(0, now()->diffInSeconds($countdownEndsAt, false));
    $days = intdiv((int) $remaining, 86400);
    $stops = [
        ['id' => 'inicio', 'label' => 'Inicio'],
        ['id' => 'mapa', 'label' => 'El mapa'],
        ['id' => 'ranking', 'label' => 'Ranking'],
        ['id' => 'la-cura', 'label' => 'La cura'],
        ['id' => 'voces', 'label' => 'Las voces'],
    ];
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>DIEM V · El ladrillo (experimento)</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
@vite(['resources/css/ladrillo.css', 'resources/js/ladrillo/main.js'])
<script type="application/json" id="diemv-config">{!! json_encode([
    'countdownEndsAt' => $countdownEndsAt->toIso8601String(),
    'worldUrl' => asset('data/world.json'),
    'routes' => [
        'cities' => route('api.cities'),
        'world' => route('api.world'),
        'country' => route('api.world.country', ['iso2' => 'XX']),
        'location' => route('api.location'),
        'voices' => route('api.voices'),
        'fans' => route('api.fans.store'),
        'audios' => route('api.audios.store'),
        'events' => route('api.events.store'),
    ],
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</head>
<body data-stop="inicio">

{{-- The page is the hero's brick (same proportions), and you walk around it. The sections are on the four upright
     faces: Inicio on one end; each long side holds two related sections side by side, and you slide from one to the
     other without the brick backing off (the map then the ranking; sending an audio then listening to the others).
     The other end and the top with the three holes are free for now (kept for something else).
     Every face is real HTML (CSS 3D) bigger than the screen; .view is the screen-sized window you see when you're in
     front of a section. #brickGl draws the exact 3D brick over it, as one. data-k: where the face is on the brick. --}}
<div class="stage" id="stage">
  <div class="brick" id="brick">

    <!-- an end: Inicio -->
    <div class="face face-inicio" data-k="1">
      <section class="stop" id="inicio" aria-label="Inicio">
        <div class="view">
          <div class="face-in">
            <p class="kicker">Construcción</p>
            <h1 class="title">
              <span><b id="days">{{ $days }}</b> días.</span>
              <span>Una ciudad.</span>
              <span>Un show.</span>
            </h1>
            <p class="count mono">Quedan <b id="clock">{{ $days }} d</b></p>
            <button class="btn btn-dark" type="button" data-go="1">¿A dónde llevamos esto? <span aria-hidden="true">→</span></button>
          </div>
        </div>
      </section>
    </div>

    <!-- a long side, «¿A dónde llevamos esto?»: the map, then the ranking -->
    <div class="face face-donde" data-k="2">
      <section class="stop stop-a" id="mapa" aria-label="El mapa">
        <div class="view">
          <canvas id="globe" aria-label="Mapa del mundo con los países que se están sumando. Arrastra para girarlo."></canvas>
          <div class="face-in face-in-left">
            <h2 class="title">¿A dónde llevamos esto?</h2>
            <p class="lead">Dinos desde qué ciudad nos escuchas y súmala al mapa.</p>
            <p class="live"><b id="people">—</b> personas en <b id="countries">—</b> países</p>
            <a class="btn btn-light" href="{{ route('home') }}#mapa">Súmate al mapa <span aria-hidden="true">→</span></a>
          </div>
        </div>
      </section>
      <section class="stop stop-b" id="ranking" aria-label="Ranking de ciudades">
        <div class="view">
          <div class="face-in">
            <h2 class="title">¿A dónde nos vamos?</h2>
            <ol class="rank">
              @foreach ($ranking as $city)
                <li style="--w: {{ round($city['visits'] / max(1, $ranking->first()['visits']) * 100) }}%">
                  <span class="rank-n mono">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                  <b>{{ $city['name'] }}</b>
                  <span class="rank-c mono">{{ $city['country'] }}</span>
                  <em>{{ number_format($city['visits'], 0, ',', '.') }}</em>
                  <i class="rank-bar"><i></i></i>
                </li>
              @endforeach
            </ol>
          </div>
        </div>
      </section>
    </div>

    <!-- the other long side, «La cura para el desamor»: send an audio, then listen to the others -->
    <div class="face face-cura" data-k="0">
      <section class="stop stop-a" id="la-cura" aria-label="La cura para el desamor">
        <div class="view">
          <div class="face-in">
            <p class="kicker kicker-ladrillo">La cura para el desamor</p>
            <h2 class="title">Antes de irte…</h2>
            <p class="lead">Envíanos un audio diciendo algo que nunca tuviste.</p>
            <a class="btn btn-ladrillo" href="{{ route('home') }}#mapa">Enviar mi audio <span aria-hidden="true">→</span></a>
          </div>
        </div>
      </section>
      <section class="stop stop-b" id="voces" aria-label="Las voces">
        <div class="view">
          <div class="face-in">
            <p class="kicker kicker-ladrillo">La cura para el desamor</p>
            <h2 class="title">Escucha a los demás</h2>
            <ol class="voices" id="voces-list"><li class="voices-empty">Todavía no hay audios aprobados.</li></ol>
          </div>
        </div>
      </section>
    </div>

    <!-- the other end: free for now -->
    <div class="face face-free" data-k="3" aria-hidden="true"></div>

    <!-- the top, with the three holes (sized and placed by the script, as in brick.js); not a section yet -->
    <div class="cap cap-top" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="cap cap-bottom" aria-hidden="true"></div>
  </div>
</div>
<canvas class="brick-gl" id="brickGl" aria-hidden="true"></canvas>

<header class="lab-top" id="top">
  <a class="logo" href="#inicio" data-go="0">DIEM V</a>
  <nav class="lab-nav mono" aria-label="Secciones">
    @foreach ($stops as $stop)
      <a href="#{{ $stop['id'] }}" data-go="{{ $loop->index }}" @if ($loop->first) aria-current="true" @endif>{{ $stop['label'] }}</a>
    @endforeach
  </nav>
  <span class="lab-count mono" aria-hidden="true"><b id="faceNo">01</b> / {{ str_pad((string) count($stops), 2, '0', STR_PAD_LEFT) }}</span>
</header>
<button class="lab-skip mono" type="button">Saltar intro →</button>
<p class="lab-hint mono is-gone" id="hint">Gira el ladrillo · rueda, flechas o desliza</p>

</body>
</html>
