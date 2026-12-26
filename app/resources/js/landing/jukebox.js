// The page's own player (meeting 2026-12-21): one bar at the bottom of every screen that plays Released and then
// Upcoming…, from the mp3s the team uploads. It never starts by itself; what someone is playing goes on when they move
// to another page of the site. The brick's holes ask for a shelf («diemv:shelf») and hear back («diemv:jukebox»).
// The voices come first: while one plays, or while someone records, the music waits («diemv:voice», {source, on}) and
// then goes on. If they press play on the music instead, the voices stop («diemv:music»).
const box = document.getElementById('jukebox');
if (box) {
  const $ = (id) => document.getElementById(id);
  const tracks = JSON.parse($('jukeboxTracks').textContent);
  const playBtn = $('jukeboxPlay'), seek = $('jukeboxSeek'), art = $('jukeboxArt'), time = $('jukeboxTime');
  const PLAY = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg>';
  const PAUSE = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 2.5h3.2v11H3.5zM9.3 2.5h3.2v11H9.3z"/></svg>';
  const KEY = 'diemv.jukebox';
  const clock = (s) => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`;

  const audio = new Audio();
  audio.preload = 'none';
  let at = 0;
  let failed = 0;                                    // tracks in a row that wouldn't load
  let waiting = false;                               // it was playing when a voice started
  const voices = new Set();                          // who's talking (or recording) now

  const tell = () => document.dispatchEvent(new CustomEvent('diemv:jukebox', { detail: { shelf: tracks[at]?.shelf ?? null, playing: !audio.paused } }));

  function show(k) {
    at = (k + tracks.length) % tracks.length;
    const track = tracks[at];
    $('jukeboxTitle').textContent = track.title;
    $('jukeboxMeta').textContent = track.meta;
    art.src = track.cover || art.dataset.default;
    for (const [id, url] of [['jukeboxSpotify', track.spotify], ['jukeboxYoutube', track.youtube]]) {
      $(id).hidden = !url;
      if (url) $(id).href = url;
    }
    seek.value = 0;
    seek.style.setProperty('--done', '0%');
    time.textContent = '';
  }

  function load(k) {
    show(k);
    audio.src = tracks[at].url;
  }

  function play() {
    if (!tracks.length || voices.has('rec')) return;     // never over a recording
    waiting = false;
    document.dispatchEvent(new CustomEvent('diemv:music'));
    if (!audio.src) load(at);
    audio.play().catch(() => tell());                    // refused by the browser: the button stays on play
  }

  function step(dir) {
    const on = !audio.paused || audio.ended;
    load(at + dir);
    if (on) play(); else tell();
  }

  playBtn.addEventListener('click', () => { if (audio.paused) play(); else { waiting = false; audio.pause(); } });
  $('jukeboxNext').addEventListener('click', () => step(1));
  $('jukeboxPrev').addEventListener('click', () => { if (audio.currentTime > 4) audio.currentTime = 0; else step(-1); });

  audio.addEventListener('play', () => { playBtn.innerHTML = PAUSE; playBtn.setAttribute('aria-label', 'Pausar'); box.classList.add('is-playing'); tell(); });
  audio.addEventListener('pause', () => { playBtn.innerHTML = PLAY; playBtn.setAttribute('aria-label', 'Reproducir'); box.classList.remove('is-playing'); tell(); });
  audio.addEventListener('playing', () => { failed = 0; });
  audio.addEventListener('ended', () => { load(at + 1); play(); });
  audio.addEventListener('error', () => { if (audio.src && ++failed < tracks.length) { load(at + 1); play(); } });
  audio.addEventListener('loadedmetadata', () => { seek.disabled = !Number.isFinite(audio.duration); });

  let seeking = false;
  audio.addEventListener('timeupdate', () => {
    const d = audio.duration;
    if (!Number.isFinite(d) || seeking) return;
    seek.value = (audio.currentTime / d) * 1000;
    seek.style.setProperty('--done', `${(audio.currentTime / d) * 100}%`);
    time.textContent = `${clock(audio.currentTime)} / ${clock(d)}`;
  });
  seek.addEventListener('input', () => { seeking = true; seek.style.setProperty('--done', `${seek.value / 10}%`); });
  seek.addEventListener('change', () => { if (Number.isFinite(audio.duration)) audio.currentTime = (seek.value / 1000) * audio.duration; seeking = false; });

  // a hole of the brick: its first track; the same hole again pauses it
  document.addEventListener('diemv:shelf', (e) => {
    const first = tracks.findIndex((track) => track.shelf === e.detail.shelf);
    if (first < 0) return;
    if (tracks[at].shelf === e.detail.shelf && audio.src) {
      if (audio.paused) play(); else audio.pause();
      return;
    }
    load(first);
    play();
  });

  document.addEventListener('diemv:voice', (e) => {
    const { source, on } = e.detail;
    if (on) {
      voices.add(source);
      if (!audio.paused) { waiting = true; audio.pause(); }
    } else {
      voices.delete(source);
      // a breath first: the next voice may start right after this one
      if (waiting) setTimeout(() => { if (waiting && !voices.size) play(); }, 700);
    }
  });

  // on to another page of the site: go on from there, if they left only a moment ago
  addEventListener('pagehide', () => {
    if (audio.paused) sessionStorage.removeItem(KEY);
    else sessionStorage.setItem(KEY, JSON.stringify({ id: tracks[at].id, time: audio.currentTime, left: Date.now() }));
  });
  try {
    const last = JSON.parse(sessionStorage.getItem(KEY));
    sessionStorage.removeItem(KEY);
    const k = last && Date.now() - last.left < 15000 ? tracks.findIndex((track) => track.id === last.id) : -1;
    if (k >= 0) {
      load(k);
      audio.currentTime = last.time;
      play();
    }
  } catch { /* no storage: it starts paused */ }

  // the phone's lock screen and the keyboard's media keys
  if (tracks.length && 'mediaSession' in navigator) {
    audio.addEventListener('play', () => {
      navigator.mediaSession.metadata = new MediaMetadata({ title: tracks[at].title, artist: 'DIEM V', artwork: [{ src: art.src }] });
    });
    navigator.mediaSession.setActionHandler('nexttrack', () => step(1));
    navigator.mediaSession.setActionHandler('previoustrack', () => step(-1));
  }
}
