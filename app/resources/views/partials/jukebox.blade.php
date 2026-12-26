{{-- The page's own player (meeting 2026-12-21), at the bottom of every screen: Released and Upcoming…, uploaded by the
     team. It never starts by itself. resources/js/landing/jukebox.js. Takes $playlist (App\Models\Release::playlist()). --}}
<aside @class(['jukebox', 'is-empty' => $playlist->isEmpty()]) id="jukebox" aria-label="Reproductor de música">
  <input class="jukebox-seek" id="jukeboxSeek" type="range" min="0" max="1000" value="0" step="1" aria-label="Avance de la canción" disabled>
  <div class="jukebox-now">
    <span class="jukebox-art"><img id="jukeboxArt" src="{{ $playlist->first()?->toPlayer()['cover'] ?? asset('ladrillo.png') }}" data-default="{{ asset('ladrillo.png') }}" alt=""></span>
    <p class="jukebox-text"><b id="jukeboxTitle">{{ $playlist->first()?->publicTitle() ?? 'Pronto' }}</b><span id="jukeboxMeta">{{ $playlist->first()?->toPlayer()['meta'] ?? 'DIEM V' }}</span></p>
  </div>
  <div class="jukebox-controls">
    <button type="button" id="jukeboxPrev" aria-label="Canción anterior" @disabled($playlist->isEmpty())><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 2.5h1.8v11H3zM13 2.5v11L5.6 8z"/></svg></button>
    <button type="button" class="jukebox-play" id="jukeboxPlay" aria-label="Reproducir" @disabled($playlist->isEmpty())><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg></button>
    <button type="button" id="jukeboxNext" aria-label="Canción siguiente" @disabled($playlist->isEmpty())><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M11.2 2.5H13v11h-1.8zM3 2.5v11L10.4 8z"/></svg></button>
  </div>
  <div class="jukebox-side">
    <span class="jukebox-time" id="jukeboxTime"></span>
    <a id="jukeboxSpotify" href="#" target="_blank" rel="noopener" data-track="spotify" aria-label="Escuchar en Spotify" hidden>@include('partials.icon', ['name' => 'spotify'])</a>
    <a id="jukeboxYoutube" href="#" target="_blank" rel="noopener" data-track="youtube" aria-label="Ver en YouTube" hidden>@include('partials.icon', ['name' => 'youtube'])</a>
    <button type="button" id="jukeboxList" aria-label="Lista de canciones" aria-expanded="false" aria-controls="jukeboxPanel" @disabled($playlist->isEmpty())><svg class="jukebox-list-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5h16M4 12h9M4 17.5h9"/><path class="fill" d="M16 11.5v8l6-4z"/></svg></button>
  </div>
  {{-- what's in the player, by shelf; jukebox.js fills it --}}
  <div class="jukebox-panel" id="jukeboxPanel" hidden></div>
  <script type="application/json" id="jukeboxTracks">{!! json_encode($playlist->map->toPlayer()->values(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
</aside>
