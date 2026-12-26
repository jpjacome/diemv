@php
    $remaining = max(0, now()->diffInSeconds($countdownEndsAt, false));
    $days = intdiv((int) $remaining, 86400);
    $clock = sprintf('%02d:%02d:%02d', intdiv((int) $remaining % 86400, 3600), intdiv((int) $remaining % 3600, 60), (int) $remaining % 60);
    $description = str_replace('{dias}', (string) $days, $t['seo.description']);
    $cityQuestion = explode('{ciudad}', $t['map.question'], 2);
    $hasRanking = $ranking !== null && $ranking->isNotEmpty();
    // the one line above the world: «150 días · una ciudad · un show» (the team's texts, without their full stops)
    $line2 = \Illuminate\Support\Str::lcfirst(rtrim($t['hero.line2'], ' .'));
    $line3 = \Illuminate\Support\Str::lcfirst(rtrim($t['hero.line3'], ' .'));
    // the walk round the brick, in order; every turn goes to the next face, never past one
    $stops = array_values(array_filter([
        ['id' => 'mapa', 'label' => 'El mundo'],
        $hasRanking ? ['id' => 'ranking', 'label' => 'Ranking'] : null,
        ['id' => 'musica', 'label' => 'Música'],
        ['id' => 'sobre', 'label' => 'Sobre'],
        ['id' => 'pie', 'label' => 'Pie', 'nav' => false],   // the footer: the other half of Sobre's side, not in the menu
    ]));
@endphp
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>DIEM V · Construcción</title>
<meta name="description" content="{{ $description }}">
<meta name="theme-color" content="#db573c">
<link rel="canonical" href="{{ route('home') }}">
<link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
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
    'startOn' => $startOn,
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
<body data-stop="mapa" data-walk="{{ implode(' ', array_column($stops, 'id')) }}">

{{-- The page is the brick, and you walk round it (resources/js/landing/brick-page.js). Its four upright faces hold the
     sections: the world (an end), the messages (a long side; the ranking beside them when it's on), the music (the
     other end), about (the other long side), and back to the world. A long side can hold two sections side by side
     (you slide from one to the other); at a corner the brick backs off, turns one face and comes back in. No face is
     ever skipped. The top, with the three holes, is kept for something later.
     Every face is real HTML (CSS 3D) bigger than the screen; .view is the screen-sized window in front of a section,
     and it scrolls when a section is taller than the screen. #brickGl draws the exact 3D brick over it while it turns.
     data-k: which face of the brick. --}}
<div class="stage" id="stage">
  <div class="brick" id="brick">

    <!-- ① a long side: the world (③ the ranking beside it once the team switches it on). The fourth side, the end
         between Sobre and the world, stays empty; the walk never crosses it. The world: Meeting 2026-12-16: Inicio and the map are one section («estas dos secciones habría que
         hacerlas una fusionadas»), in one column, the world in the centre and the biggest thing («el mundo es lo más grande
         y es el centro»). Above it, one line: «150 días · una ciudad · un show», counting down. Below it, the biggest
         words, «¿A dónde llevamos esto?», and the city: the globe zooms in → email «Quiero estar ahí» → the audio pop-up.
         Top right, a way straight to the messages. -->
    <div class="face" data-k="2">
      <section @class(['stop stop--oscuro', 'stop-a' => $hasRanking]) id="mapa" aria-labelledby="heroTitle">
        <div class="view">
          <div class="map">
            <canvas id="globe" aria-label="Mapa del mundo con los países que se están sumando a la construcción. Arrastra para girarlo y toca un país para ver su información."></canvas>

            <div class="world-top" id="worldTop">
              <p class="world-kicker">{{ $t['hero.kicker'] }}</p>
              <h1 class="world-line" id="heroTitle"><span id="days">{{ $days }}</span> días · {{ $line2 }} · {{ $line3 }}</h1>
            </div>

            <a class="world-voice" id="worldVoice" href="#mensajes" data-cura>
              <span class="world-voice-q">{{ $t['audio.title'] }}</span>
              <span class="world-voice-go">{{ $t['audio.record'] }} <span aria-hidden="true">→</span></span>
            </a>

            <div class="ask" id="ask">
              <h2 class="ask-title" id="askTitle" aria-live="polite" data-default="{{ $t['map.title'] }}">{{ $t['map.title'] }}</h2>

              <div class="ask-card">
                <div class="ask-step" data-step="city">
                  <div class="city-row">
                    <div class="city">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
                      <input id="city" type="search" placeholder="Escribe tu ciudad" autocomplete="off" spellcheck="false"
                             role="combobox" aria-expanded="false" aria-controls="cityResults" aria-autocomplete="list" aria-label="Tu ciudad">
                      <ul id="cityResults" role="listbox" hidden></ul>
                    </div>
                    <button class="btn" type="button" id="cityGo">{{ $t['map.go'] }} <span aria-hidden="true">→</span></button>
                  </div>
                  <p class="ask-lead">{{ $t['map.lead'] }}</p>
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

            <!-- the bottom line: live numbers, then who joined lately -->
            <div class="world-foot">
              <p class="world-live mono" id="heroLive"><i aria-hidden="true"></i>En vivo · <b id="heroTotal">—</b> personas en <b id="heroCountries">—</b> países<span class="world-you"> · Estás en <b id="heroWhere">…</b></span></p>
              <div class="ticker" id="tickerBox" aria-hidden="true" hidden><div class="ticker-track" id="ticker"></div></div>
            </div>

            <p class="hint mono" aria-hidden="true">Arrastra para girar · Toca un país</p>
            <div class="panel-line" aria-hidden="true"></div>
            <aside class="panel" id="panel" aria-label="Información del país" inert></aside>
            <div class="you-tag mono" id="youTag" aria-hidden="true"></div>
            <p class="fallback" id="fallback" hidden>Tu navegador no puede mostrar el mundo en 3D, pero puedes buscar tu ciudad igual.</p>
          </div>
        </div>
      </section>

      @if ($hasRanking)
      <!-- ③ the city ranking, switched on from the admin («en algún punto activamos la visualización de esto») -->
      <section class="stop stop--oscuro stop-b" id="ranking" aria-labelledby="rankingTitle">
        <div class="view">
          <div class="ranking">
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
          </div>
        </div>
      </section>
      @endif
    </div>

    <!-- an end, empty since Música moved to the top (2026-12-21): never in front, only seen in a turn -->
    <div class="face" data-k="3" aria-hidden="true"></div>

    <!-- the other long side: ⑥ Sobre DIEM V with the photos, then the footer on the other half (a slide, like the world
         and the ranking; JPJ 2026-12-21) -->
    <div class="face" data-k="0">
      <section class="stop stop--oscuro stop-a" id="sobre" aria-labelledby="aboutTitle">
        <div class="view">
          <div class="about">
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
          </div>
        </div>
      </section>
      <section class="stop stop--ladrillo stop-b" id="pie" aria-label="DIEM V: redes y créditos">
        <div class="view">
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
        </div>
      </section>
    </div>

    <!-- the empty end: the walk stops at the footer and at the world, so it's never in front (JPJ: «it can leave a side, it
         cannot skip») -->
    <div class="face" data-k="1" aria-hidden="true"></div>

    <!-- the top, with the three holes (sized and placed by the script, as in brick.js): kept for something later -->
    <div class="cap cap-top" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="cap cap-bottom" aria-hidden="true"></div>
  </div>
</div>
<canvas class="brick-gl" id="brickGl" aria-hidden="true"></canvas>
<!-- ⑤ Música, on the brick's top (JPJ 2026-12-21): after the world the brick tilts up until its top looks straight at
     you, on the left, and each of its three holes is a release (the single, EP I, EP II). What's out sits in its hole
     like a record; what's coming is a «?» (meeting 2026-12-16: unrevealed, «en construcción»). Not on a face: the
     brick turns to it (brick-page.js puts the holes where the 3D brick draws them). -->
@php
    $discs = $releases->take(3)->values();
@endphp
<section class="stop stop-top" id="musica" aria-labelledby="musicTitle">
  <div class="view">
    <div class="discs" aria-hidden="true">
      @foreach ($discs as $release)
        <button type="button" tabindex="-1" @class(['disc', 'disc--coming' => $release->isUpcoming()]) data-disc="{{ $loop->index }}">
          @if ($release->isUpcoming())
            <span class="disc-q">?</span>
          @elseif ($release->coverUrl())
            <img src="{{ $release->coverUrl() }}" alt="" loading="lazy">
          @else
            <span class="disc-label"></span>
          @endif
        </button>
      @endforeach
    </div>

    <div class="music">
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

      @if ($discs->isNotEmpty())
        <ol class="disc-list">
          @foreach ($discs as $release)
            <li @class(['release', 'release--coming' => $release->isUpcoming()]) data-disc="{{ $loop->index }}">
              <span class="release-no mono" aria-hidden="true">{{ $loop->iteration }}</span>
              <div>
                <p class="release-meta mono">{{ $release->type->getLabel() }} · {{ $release->isUpcoming() ? 'Pronto' : $release->released_on->year }}</p>
                @if ($release->isUpcoming())
                  <h3><span aria-hidden="true">?</span><span class="sr-only">{{ $release->title }}</span></h3>
                @else
                  <h3>{{ $release->title }}</h3>
                  @if ($release->spotify_url || $release->youtube_url)
                    <p class="release-links">
                      {{-- a player link opens the player in a pop-up (#tune); anything else (a search, a channel) links out --}}
                      @foreach (['spotify' => ['Spotify', $release->spotify_url, $release->spotifyEmbedUrl()], 'youtube' => ['YouTube', $release->youtube_url, $release->youtubeEmbedUrl()]] as $service => [$name, $url, $embed])
                        @if ($embed)
                          <button type="button" data-tune="{{ $embed }}" data-tune-kind="{{ $service }}" data-tune-title="{{ $release->title }} · {{ $name }}" data-track="{{ $service }}">@include('partials.icon', ['name' => $service]) {{ $name }}</button>
                        @elseif ($url)
                          <a href="{{ $url }}" target="_blank" rel="noopener" data-track="{{ $service }}">@include('partials.icon', ['name' => $service]) {{ $name }}</a>
                        @endif
                      @endforeach
                    </p>
                  @endif
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      @endif
    </div>
  </div>
</section>

<header class="top" id="top">
  <!-- the brick, small, is the page's mark; it opens «Sobre DIEM V» (meeting 2026-12-16). The name goes small next to it. -->
  <a class="logo-brick" href="#sobre" data-go="sobre" aria-label="Sobre DIEM V"><img src="{{ asset('ladrillo.png') }}" alt="" width="46" height="37"></a>
  <a class="logo" href="#mapa" data-go="mapa" aria-label="DIEM V · inicio">DIEM V</a>
  <nav class="nav mono" aria-label="Secciones">
    @foreach (array_filter($stops, fn (array $stop): bool => $stop['nav'] ?? true) as $stop)
      <a href="#{{ $stop['id'] }}" data-go="{{ $stop['id'] }}" @if ($loop->first) aria-current="true" @endif>{{ $stop['label'] }}</a>
      @if ($loop->first)
        <a href="#mensajes" data-cura>Mensajes</a>
      @endif
    @endforeach
  </nav>
  <span class="face-count mono" aria-hidden="true"><b id="faceNo">01</b> / {{ str_pad((string) count($stops), 2, '0', STR_PAD_LEFT) }}</span>
</header>
<!-- the loader: the intro brick is the page loading (brick-page.js fills the meter) -->
<div class="loader" id="loader" role="status"><p class="loader-text mono">Construyendo</p><div class="loader-bar" aria-hidden="true"><i id="loaderBar"></i></div></div>

<!-- ④ «Antes de irte… ¿Tienes la cura para el desamor?» (wireframe screen 3). Not a section of the brick: it opens on top
     as part of joining (city → zoom → email → this), from «Graba tu respuesta» top right of the world, from the menu, and
     on arrival when the team chooses it in «Portada» (meeting 2026-12-16: «no es una sección… es parte de la misma
     acción»; «esta sección desaparece y esto va a aparecer después en el pop up»). The talking heads stand around the
     question (two bricks for a head): grey while silent, the one speaking turns red and its top brick lifts with the voice. The sponsor's billboard bottom left, the socials right. -->
{{-- one pop-up for every music player: the iframe is only made when someone presses play (nothing from Spotify
     or YouTube loads before that) and is removed on close, which stops the music --}}
<dialog class="tune" id="tune" aria-labelledby="tuneTitle">
  <div class="tune-head">
    <p class="tune-title" id="tuneTitle"></p>
    <button class="tune-close" type="button" data-close-tune aria-label="Cerrar">×</button>
  </div>
  <div class="tune-frame" id="tuneFrame"></div>
</dialog>

<dialog class="cura" id="cura" aria-labelledby="joinTitle">
  <button class="cura-back mono" type="button" data-close-cura>← Volver al mundo</button>
  <div class="messages">
    <div class="cats heads" aria-hidden="true">
      @include('partials.cabeza', ['class' => 'cat-1', 'k' => 1, 'delay' => 0, 'body' => '#8f8d8b'])
      @include('partials.cabeza', ['class' => 'cat-2', 'k' => .8, 'delay' => .8, 'body' => '#a3a19e'])
      @include('partials.cabeza', ['class' => 'cat-3', 'k' => .9, 'delay' => 1.6, 'body' => '#7c7a78'])
      @include('partials.cabeza', ['class' => 'cat-4', 'k' => .95, 'delay' => .4, 'body' => '#9a9895'])
      @include('partials.cabeza', ['class' => 'cat-5', 'k' => .85, 'delay' => 1.2, 'body' => '#6f6d6b'])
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
  </div>
</dialog>

<!-- outside the brick, so they follow the pointer and the screen, not a face -->
<div class="tip" id="tip" role="status"></div>
<div class="toast" id="toast" role="status"></div>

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
