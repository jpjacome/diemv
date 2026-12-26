@php
    $remaining = max(0, now()->diffInSeconds($countdownEndsAt, false));
    $days = intdiv((int) $remaining, 86400);
    $clock = sprintf('%02d:%02d:%02d', intdiv((int) $remaining % 86400, 3600), intdiv((int) $remaining % 3600, 60), (int) $remaining % 60);
    $description = str_replace('{dias}', (string) $days, $t['seo.description']);
    $cityQuestion = explode('{ciudad}', $t['map.question'], 2);
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>DIEM V · Construcción</title>
<meta name="description" content="{{ $description }}">
<meta name="theme-color" content="#ce441f">
<link rel="canonical" href="{{ route('home') }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<meta property="og:type" content="website">
<meta property="og:title" content="DIEM V · Construcción">
<meta property="og:description" content="{{ $description }}">
<meta property="og:url" content="{{ route('home') }}">
<meta property="og:image" content="{{ $shareImage }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:locale" content="es_EC">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="{{ $shareImage }}">
<script type="application/ld+json">{!! json_encode(array_filter([
    '@@context' => 'https://schema.org',
    '@type' => 'MusicGroup',
    'name' => 'DIEM V',
    'url' => route('home'),
    'description' => $description,
    'image' => $shareImage,
    'foundingLocation' => ['@type' => 'Place', 'name' => 'Quito, Ecuador'],
    'sameAs' => array_values($socials),
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@vite(['resources/css/landing.css', 'resources/js/landing/main.js'])
<script type="application/json" id="diemv-config">{!! json_encode([
    'countdownEndsAt' => $countdownEndsAt->toIso8601String(),
    'worldUrl' => asset('data/world.json'),
    'joinedPlace' => $joinedPlace,
    'shareText' => $t['share.text'],
    'sponsorId' => $sponsor?->id,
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
<body class="is-intro">

<!-- intro: loading counter + skip -->
<div class="intro-meta mono" aria-hidden="true">
  <span>Construyendo</span> <b id="pct">000</b><span>%</span>
</div>
<button class="intro-skip mono" id="skip" type="button">Saltar intro →</button>

<!-- ① the hero: background → headline → brick, stacked -->
<section class="screen" id="inicio">
<canvas id="bg" aria-hidden="true"></canvas>

<header class="top">
  <nav class="nav nav-left mono" aria-label="Secciones">
    <a href="#mapa" data-ask>El mapa</a>
    <a href="#mapa" data-ask>Únete</a>
  </nav>
  <a class="logo" href="#inicio" aria-label="DIEM V · inicio">DIEM V</a>
  <nav class="nav nav-right mono" aria-label="Más secciones">
    <a href="#mensajes">Mensajes</a>
    <a href="#musica">Música</a>
    <a href="#sobre">Sobre</a>
  </nav>
</header>

<!-- team, WhatsApp 2026-12-10: «Construcción» small; bigger, «150 días, una ciudad, un show», counting down live -->
<main class="hero">
  <div class="hero-block">
    <p class="hero-kicker">{{ $t['hero.kicker'] }}</p>
    <h1 class="hero-title" id="heroTitle">
      <span class="ln" style="--i:0"><span id="days">{{ $days }}</span> días.</span>
      <span class="ln" style="--i:1">{{ $t['hero.line2'] }}</span>
      <span class="ln" style="--i:2">{{ $t['hero.line3'] }}</span>
    </h1>
    <p class="hero-count mono">Quedan <b id="countdown">{{ $days }} d · {{ $clock }}</b></p>
  </div>
  <div class="hero-foot">
    <div class="hero-live" id="heroLive">
      <p class="live-label mono"><i></i>En vivo</p>
      <p class="live-total"><b id="heroTotal">—</b> personas en <b id="heroCountries">—</b> países</p>
      <p class="live-you mono">Estás en <b id="heroWhere">…</b></p>
    </div>
    <a class="hero-cta" href="#mapa" data-ask>{{ $t['hero.cta'] }} <span aria-hidden="true">↓</span></a>
  </div>
</main>

<!-- the brick rests on the headline; clicks pass through to the page -->
<canvas id="scene" aria-hidden="true"></canvas>
</section>

<!-- ② the map: city → the globe zooms in → email («Quiero estar ahí») → the audio pop-up -->
<section class="map" id="mapa" aria-labelledby="askTitle">
  <canvas id="globe" aria-label="Mapa del mundo con los países que se están sumando a la construcción. Arrastra para girarlo y toca un país para ver su información."></canvas>
  <div class="frame" aria-hidden="true"><i></i><i></i><i></i><i></i></div>

  <div class="ask" id="ask">
    <h2 class="ask-title" id="askTitle" aria-live="polite" data-default="{{ $t['map.title'] }}">{{ $t['map.title'] }}</h2>

    <div class="ask-card">
      <div class="ask-step" data-step="city">
        <p class="ask-lead">{{ $t['map.lead'] }}</p>
        <div class="city">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
          <input id="city" type="search" placeholder="Escribe tu ciudad" autocomplete="off" spellcheck="false"
                 role="combobox" aria-expanded="false" aria-controls="cityResults" aria-autocomplete="list" aria-label="Tu ciudad">
          <ul id="cityResults" role="listbox" hidden></ul>
        </div>
        <button class="ask-guess" id="guess" type="button" hidden></button>
      </div>

      <form class="ask-step" data-step="email" id="emailForm" novalidate hidden>
        <p class="ask-q">{{ $cityQuestion[0] }}@isset($cityQuestion[1])<span data-city>tu ciudad</span>{{ $cityQuestion[1] }}@endisset</p>
        <p class="ask-lead">{{ $t['map.promise'] }}</p>
        <div class="field">
          <input id="email" name="email" type="email" placeholder="Tu email" autocomplete="email" required aria-describedby="emailError">
          <button class="btn" type="submit">{{ $t['map.button'] }} <span aria-hidden="true">→</span></button>
        </div>
        <label class="check"><input id="consent" name="consent" type="checkbox" required> <span>{{ $t['map.consent'] }} <a class="link" href="{{ route('privacy') }}" target="_blank">Privacidad</a></span></label>
        <label class="hp" aria-hidden="true">Sitio web <input name="website" type="text" tabindex="-1" autocomplete="off"></label>
        <p class="ask-error" id="emailError" role="alert"></p>
        <button class="ask-back mono" type="button" data-change>← Cambiar ciudad</button>
      </form>

      <div class="ask-step" data-step="done" hidden>
        <p class="ask-q">Listo. Si llevamos el show a <span data-city>tu ciudad</span>, te enteras primero.</p>
        <button class="btn" type="button" id="openAudio">Envía tu audio <span aria-hidden="true">→</span></button>
        <button class="ask-back mono" type="button" data-change>← Cambiar ciudad</button>
      </div>
    </div>
  </div>

  <p class="hint mono" aria-hidden="true">Arrastra para girar · Toca un país</p>
  <div class="panel-line" aria-hidden="true"></div>
  <aside class="panel" id="panel" aria-label="Información del país" inert></aside>
  <div class="you-tag mono" id="youTag" aria-hidden="true"></div>
  <div class="tip" id="tip" role="status"></div>
  <div class="ticker" id="tickerBox" aria-hidden="true" hidden><div class="ticker-track" id="ticker"></div></div>
  <div class="toast" id="toast" role="status"></div>
  <p class="fallback" id="fallback" hidden>Tu navegador no puede mostrar el mundo en 3D, pero puedes buscar tu ciudad igual.</p>
</section>

@if ($ranking !== null && $ranking->isNotEmpty())
<!-- ③ the city ranking, switched on from the admin («en algún punto activamos la visualización de esto») -->
<section class="ranking" id="ranking" aria-labelledby="rankingTitle">
  <div class="ranking-in">
    <h2 id="rankingTitle">¿A dónde nos vamos?</h2>
    <ol class="rank" id="rankList">
      @foreach ($ranking as $k => $city)
        <li>
          <span class="n mono">{{ sprintf('%02d', $k + 1) }}</span>
          <b>{{ $city['name'] }}</b><em>{{ number_format($city['visits'], 0, ',', '.') }}</em>
          <span class="bar"><i style="--w:{{ round($city['visits'] / $ranking->first()['visits'] * 100, 1) }}%;--k:{{ $k }}"></i></span>
          <small>{{ $city['country'] }}</small>
        </li>
      @endforeach
    </ol>
    <dl class="rank-stats">
      <div><dt class="mono">Ciudades participantes</dt><dd>{{ number_format($rankingCityCount, 0, ',', '.') }}</dd></div>
      <div><dt class="mono">Días restantes</dt><dd data-days>{{ $days }}</dd></div>
    </dl>
  </div>
</section>
@endif

<!-- ④ «Mensajes anónimos» (wireframe screen 3): the cats in balaclavas hold «Shh» signs around the card; their mouths
     move with the voice that's playing. The sponsor's billboard bottom left, the social links on the right edge. -->
<section class="messages" id="mensajes" aria-labelledby="joinTitle">
  <div class="cats" aria-hidden="true">
    @include('partials.cat', ['class' => 'cat-1', 'art' => 1, 'k' => 1, 'delay' => 0, 'sign' => $t['messages.sign']])
    @include('partials.cat', ['class' => 'cat-2', 'art' => 4, 'k' => .7, 'delay' => .8, 'sign' => $t['messages.sign']])
    @include('partials.cat', ['class' => 'cat-3', 'art' => 2, 'k' => .85, 'delay' => 1.6, 'sign' => $t['messages.sign']])
    @include('partials.cat', ['class' => 'cat-4', 'art' => 3, 'k' => .95, 'delay' => .4, 'sign' => $t['messages.sign']])
    @include('partials.cat', ['class' => 'cat-5', 'art' => 5, 'k' => .6, 'delay' => 1.2, 'sign' => $t['messages.sign']])
  </div>

  <div class="messages-in">
    <!-- the team's «03 — Conexión emocional y cocreación», word for word; the same texts (audio.*) open the pop-up -->
    <div class="join">
      <p class="messages-kicker mono">{{ $t['audio.kicker'] }}</p>
      <h2 class="join-title" id="joinTitle">{{ $t['audio.title'] }}</h2>
      <p class="join-lead">{{ $t['audio.prompt'] }}</p>
      <p class="join-show">{{ $t['audio.show'] }}</p>
      <button class="join-mic" type="button" id="joinAudio" data-join-audio>
        <span class="join-mic-circle"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg></span>
        <span class="join-mic-label">{{ $t['audio.record'] }}</span>
      </button>
      <p class="join-hint">{{ $t['audio.hint'] }}</p>
      <button class="link join-small" type="button" data-join-audio><svg class="rec-upload" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4m0 0L7.5 8.5M12 4l4.5 4.5M5 15v4h14v-4"/></svg>{{ $t['audio.upload'] }}</button>
    </div>

    <div class="player" id="player" aria-label="Mensajes anónimos">
      <div class="player-controls">
        <button type="button" id="prevVoice" aria-label="Mensaje anterior"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M12 2.5v11L4 8z"/></svg></button>
        <button type="button" class="player-play" id="playVoice" aria-label="Escuchar"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg></button>
        <button type="button" id="nextVoice" aria-label="Mensaje siguiente"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11L12 8z"/></svg></button>
      </div>
      <p class="player-now" aria-live="polite"><b id="voicePlace">—</b> <span class="mono" id="voiceTime"></span></p>
      <div class="player-bar" aria-hidden="true"><i id="voiceBar"></i></div>
      <p class="player-caption mono">{{ $t['messages.player'] }}</p>
    </div>
  </div>

  @if ($sponsor)
    <a class="sponsor" @if ($sponsor->url) href="{{ $sponsor->url }}" target="_blank" rel="sponsored noopener" @endif data-sponsor="{{ $sponsor->id }}">
      <span class="sponsor-label mono">Auspicia</span>
      <img class="sponsor-logo" src="{{ $sponsor->logoUrl() }}" alt="{{ $sponsor->name }}">
      @if ($sponsor->catUrl())
        <img class="sponsor-cat" src="{{ $sponsor->catUrl() }}" alt="" loading="lazy">
      @endif
    </a>
  @endif

  @if ($socials)
    <nav class="socials" aria-label="DIEM V en redes">
      @foreach ($socials as $network => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener" data-track="{{ $network }}" aria-label="DIEM V en {{ \App\Models\SiteEvent::CLICK_SUBJECTS[$network] }}">@include('partials.icon', ['name' => $network])</a>
      @endforeach
    </nav>
  @endif
</section>

<!-- ⑤ Música: the single and the EPs, the song made with their voices once it's out, the tickets -->
<section class="music" id="musica" aria-labelledby="musicTitle">
  <div class="music-in">
    <div class="music-head">
      <h2 id="musicTitle">{{ $t['music.title'] }}</h2>
      <p>{{ $t['music.lead'] }}</p>
      @if ($tickets)
        <a class="btn-main" href="{{ $tickets['url'] }}" target="_blank" rel="noopener" data-track="tickets">@include('partials.icon', ['name' => 'ticket']) {{ $tickets['label'] }}</a>
      @endif
    </div>

    @if ($song)
      <a class="song" href="{{ $song }}" target="_blank" rel="noopener" data-track="song">
        <span class="mono">Ya salió</span>
        <b>{{ $t['music.song'] }}</b>
        <span class="song-go" aria-hidden="true">→</span>
      </a>
    @endif

    @if ($releases->isNotEmpty())
      <ul class="releases">
        @foreach ($releases as $release)
          <li class="release">
            <div class="cover">
              @if ($release->coverUrl())
                <img src="{{ $release->coverUrl() }}" alt="Portada de «{{ $release->title }}»" loading="lazy">
              @else
                <span class="cover-blank" aria-hidden="true"><i></i><i></i><i></i></span>
              @endif
            </div>
            <p class="release-meta mono">{{ $release->type->getLabel() }} · {{ $release->isUpcoming() ? 'Pronto' : $release->released_on->year }}</p>
            <h3>{{ $release->title }}</h3>
            @if ($release->spotify_url || $release->youtube_url)
              <p class="release-links">
                @if ($release->spotify_url)
                  <a href="{{ $release->spotify_url }}" target="_blank" rel="noopener" data-track="spotify">@include('partials.icon', ['name' => 'spotify']) Spotify</a>
                @endif
                @if ($release->youtube_url)
                  <a href="{{ $release->youtube_url }}" target="_blank" rel="noopener" data-track="youtube">@include('partials.icon', ['name' => 'youtube']) YouTube</a>
                @endif
              </p>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</section>

<!-- ⑥ About DIEM V, with photos -->
<section class="about" id="sobre" aria-labelledby="aboutTitle">
  <div class="about-in">
    <h2 id="aboutTitle">{{ $t['about.title'] }}</h2>
    <div class="about-text">
      @foreach (array_filter(array_map('trim', preg_split('/\R{2,}/', $t['about.body']))) as $paragraph)
        <p>{{ $paragraph }}</p>
      @endforeach
    </div>
    @if ($photos->isNotEmpty())
      <ul class="gallery">
        @foreach ($photos as $photo)
          <li><img src="{{ $photo->url() }}" alt="{{ $photo->alt }}" loading="lazy"></li>
        @endforeach
      </ul>
    @endif
  </div>
</section>

<footer class="foot">
  <p class="foot-logo">DIEM V</p>
  @if ($socials)
    <p class="foot-links mono">
      @foreach ($socials as $network => $url)
        <a href="{{ $url }}" target="_blank" rel="noopener" data-track="{{ $network }}">{{ \App\Models\SiteEvent::CLICK_SUBJECTS[$network] }}</a>
      @endforeach
    </p>
  @endif
  <p class="foot-small mono">
    <a href="{{ route('privacy') }}">Privacidad</a> ·
    Datos de ciudades: <a href="https://www.geonames.org/" target="_blank" rel="noopener">GeoNames</a> (CC BY 4.0) ·
    © {{ now()->year }} DIEM V
  </p>
</footer>

<!-- the pop-up after the email: «¿Tienes la cura para el desamor?» (the team's «03 · Conexión emocional y cocreación») → listen → record → «Ahora eres parte de esto.» -->
<dialog class="audio" id="audio" aria-labelledby="audioTitle">
  <button class="audio-close" type="button" data-close aria-label="Cerrar">×</button>

  <div class="audio-view" data-view="record">
    <p class="mono audio-kicker">{{ $t['audio.kicker'] }}</p>
    <h2 id="audioTitle">{{ $t['audio.title'] }}</h2>
    <p class="audio-lead">{{ $t['audio.prompt'] }}</p>
    <p class="audio-show">{{ $t['audio.show'] }}</p>

    <div class="audio-block" id="listen" hidden>
      <div class="audio-block-head">
        <h3>Escucha a los demás</h3>
        <button class="link mono" type="button" id="skipListen">Saltar →</button>
      </div>
      <ul class="voices" id="voices"></ul>
    </div>

    <div class="audio-block" id="yours">
      <div class="audio-block-head"><h3>{{ $t['audio.record'] }}</h3><span class="audio-hint">{{ $t['audio.hint'] }}</span></div>
      <div class="rec">
        <button class="rec-btn" id="recBtn" type="button"><i aria-hidden="true"></i><span>Grabar</span></button>
        <div class="rec-meter" aria-hidden="true"><i id="recBar"></i></div>
        <span class="rec-time mono" id="recTime">0:00 / 0:30</span>
      </div>
      <audio id="recPlayback" controls hidden></audio>
      <p class="rec-or"><label class="link" for="recFile"><svg class="rec-upload" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 15V4m0 0L7.5 8.5M12 4l4.5 4.5M5 15v4h14v-4"/></svg>{{ $t['audio.upload'] }}</label><input id="recFile" type="file" accept="audio/*" hidden></p>
      <p class="rec-msg" id="recMsg" role="status"></p>
      <label class="check"><input type="checkbox" id="voiceOk"> <span>{{ $t['audio.consent'] }}</span></label>
    </div>

    <div class="audio-actions">
      <button class="btn-main" id="sendAudio" type="button" disabled>Enviar mi audio <span aria-hidden="true">→</span></button>
      <button class="link" type="button" data-close>{{ $t['audio.later'] }}</button>
    </div>
  </div>

  <!-- the team's «04 · Recompensa y difusión orgánica» -->
  <div class="audio-view audio-done" data-view="done" hidden>
    <svg class="done-check" viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="24" r="21"/><path d="m15 24.5 6 6 12-13"/></svg>
    <h2>{{ $t['audio.done_title'] }}</h2>
    <p>{{ $t['audio.done_text'] }}</p>
    <p class="done-days">Nos quedan <b data-days>{{ $days }}</b> días para hacerlo realidad.</p>
    <button class="btn-main" id="share" type="button"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="2.6"/><circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="19" r="2.6"/><path d="m8.3 10.8 7.4-4.4M8.3 13.2l7.4 4.4"/></svg><span>Comparte con alguien de tu ciudad</span></button>
    <p class="done-city">Hagamos que esto llegue a <b data-city>tu ciudad</b>.</p>
  </div>
</dialog>

</body>
</html>
