// ④ «Antes de irte… ¿Tienes la cura para el desamor?» (wireframe screen 3): a player for the approved voices (only
// their place, never a name), and the cats in balaclavas around it move their mouths with the voice (Web Audio: the
// volume of each frame opens the mouths, CSS does the drawing). Also: «Graba tu respuesta», the clicks out and the
// sponsor's views and clicks.
// It isn't a section of the brick but a screen on top (meeting 2026-12-16: «es parte de la misma acción»): it opens
// after the email (map.js sends «diemv:cura»), from [data-cura] links (top right of the world, the menu), and on
// arrival with #mensajes or when the team chose it in «Portada».
import { $, config, getJSON, pad2, reduced, track } from './shared.js';

const cura = $('#cura');
const section = $('#cura .messages');
const placeEl = $('#voicePlace');
const timeEl = $('#voiceTime');
const barEl = $('#voiceBar');
const playBtn = $('#playVoice');

const PLAY = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg>';
const PAUSE = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 2.5h3.2v11H3.5zM9.3 2.5h3.2v11H9.3z"/></svg>';
const fmtSec = (x) => `${Math.floor(x / 60)}:${pad2(Math.floor(x % 60))}`;

let voices = [];
let at = 0;
const audio = new Audio();
audio.preload = 'none';

// ── the voices: a shuffled list from the server ─────────────────────────────
getJSON(`${config.routes.voices}?todas=1`)
  .then((data) => {
    voices = data.voices;
    if (!voices.length) {
      section.classList.add('is-empty');
      placeEl.textContent = 'Todavía no hay mensajes aprobados.';
      return;
    }
    show(0);
  })
  .catch(() => {
    section.classList.add('is-empty');
    placeEl.textContent = 'Los mensajes no cargaron. Prueba otra vez en un momento.';
  });

const heads = [...document.querySelectorAll('#cura .head')];
// who speaks each message, in turn: the big one bottom left, then the one top right (cat-5), then the rest
const SPEAKERS = ['cat-1', 'cat-5', 'cat-4', 'cat-2', 'cat-3'];
const speaker = (k) => heads.find((head) => head.classList.contains(SPEAKERS[k % SPEAKERS.length]));
function show(k) {
  at = (k + voices.length) % voices.length;
  const v = voices[at];
  // one head speaks each message, in turn (it turns red and talks; the others stay grey)
  heads.forEach((head) => head.classList.toggle('is-speaking', head === speaker(at)));
  placeEl.textContent = v.place;
  timeEl.textContent = v.duration ? fmtSec(v.duration) : '';
  barEl.style.transform = 'scaleX(0)';
}

function play(k = at) {
  if (!voices.length) return;
  if (k !== at || !audio.src) {
    show(k);
    audio.src = voices[at].url;
  }
  connectMouths();
  audio.play().then(() => track('play', voices[at].id)).catch(() => stop());
}

function stop() {
  audio.pause();
  section.classList.remove('is-talking');
  playBtn.innerHTML = PLAY;
  playBtn.setAttribute('aria-label', 'Escuchar');
}

playBtn.addEventListener('click', () => (audio.paused ? play() : stop()));
$('#prevVoice').addEventListener('click', () => { const wasPlaying = !audio.paused; audio.removeAttribute('src'); show(at - 1); if (wasPlaying) play(); });
$('#nextVoice').addEventListener('click', () => { const wasPlaying = !audio.paused; audio.removeAttribute('src'); show(at + 1); if (wasPlaying) play(); });

audio.addEventListener('play', () => {
  voice(true);
  section.classList.add('is-talking');
  playBtn.innerHTML = PAUSE;
  playBtn.setAttribute('aria-label', 'Pausar');
  requestAnimationFrame(talk);
});
audio.addEventListener('pause', () => { stop(); voice(false); });
audio.addEventListener('timeupdate', () => {
  const d = audio.duration || voices[at]?.duration || 0;
  if (d) {
    barEl.style.transform = `scaleX(${Math.min(1, audio.currentTime / d)})`;
    timeEl.textContent = `${fmtSec(audio.currentTime)} / ${fmtSec(d)}`;
  }
});
// one after the other, like a radio of anonymous messages
audio.addEventListener('ended', () => {
  audio.removeAttribute('src');
  if (voices.length > 1) play(at + 1); else stop();
});

// the pop-up has its own voices, and the music its own bar: never two at once
const voice = (on) => document.dispatchEvent(new CustomEvent('diemv:voice', { detail: { source: 'cura', on } }));
for (const other of ['diemv:audio', 'diemv:music']) document.addEventListener(other, () => { if (!audio.paused) stop(); });

// ── the cats' mouths follow the voice ───────────────────────────────────────
let analyser = null, samples = null, open = 0;
function connectMouths() {
  if (analyser || !window.AudioContext) {
    analyser?.context.resume();
    return;
  }
  try {
    const ctx = new AudioContext();
    const source = ctx.createMediaElementSource(audio);
    analyser = ctx.createAnalyser();
    analyser.fftSize = 512;
    samples = new Uint8Array(analyser.fftSize);
    source.connect(analyser);
    analyser.connect(ctx.destination);
  } catch {
    analyser = null;            // no Web Audio: the cats just bob while it plays
  }
}

let syllable = false;
function talk() {
  if (audio.paused) {
    section.style.setProperty('--open', '0');
    return;
  }
  let level = 0.35 + 0.35 * Math.abs(Math.sin(performance.now() / 110));   // without an analyser: a steady chatter
  if (analyser) {
    analyser.getByteTimeDomainData(samples);
    let sum = 0;
    for (const s of samples) sum += ((s - 128) / 128) ** 2;
    level = Math.min(1, Math.sqrt(sum / samples.length) * 5.5);             // RMS, scaled so speech opens them wide
  }
  open += (level - open) * (level > open ? 0.6 : 0.25);                     // opens fast, closes a bit slower
  if (open > 0.18 && !syllable) {                                          // a new syllable: each one opens a bit differently
    syllable = true;
    const head = speaker(at);
    const pick = (lo, hi) => (lo + Math.random() * (hi - lo)).toFixed(2);
    head?.style.setProperty('--tilt', pick(0.6, 1));
    head?.style.setProperty('--lift', pick(0.5, 1));
    head?.style.setProperty('--drop', pick(0.5, 1));
    head?.style.setProperty('--skew', pick(-1, 1));
  } else if (open < 0.08) {
    syllable = false;
  }
  section.style.setProperty('--open', (reduced ? Math.min(open, 0.4) : open).toFixed(3));
  requestAnimationFrame(talk);
}

// ── the screen on top: open, close, and where the URL points meanwhile ──
let sponsorSeen = false;
function openCura() {
  if (!cura.open) cura.showModal();
  cura.append($('#jukebox'));                  // a modal covers the page: the player comes along, so it's always at hand
  history.replaceState(null, '', '#mensajes');
  const billboard = $('[data-sponsor]');
  if (billboard && !sponsorSeen) {             // one view per visit, the first time the screen opens
    sponsorSeen = true;
    track('sponsor_view', null, { sponsor_id: Number(billboard.dataset.sponsor) });
  }
}
cura.addEventListener('close', () => {
  stop();
  document.body.append($('#jukebox'));
  history.replaceState(null, '', `#${document.body.dataset.stop}`);
});
document.addEventListener('diemv:cura', openCura);
document.addEventListener('click', (e) => {
  if (e.target.closest('[data-cura]')) { e.preventDefault(); openCura(); }
  if (e.target.closest('[data-close-cura]')) cura.close();
});
// on arrival: the link from the emails (#mensajes), or the team's «Portada»; once the brick has landed (map.js waits
// for its data before this script runs, so the brick may be down already)
const arrive = () => { if (location.hash === '#mensajes' || (!location.hash && config.startOn === 'mensajes')) openCura(); };
if (document.body.classList.contains('is-ready')) arrive();
else document.addEventListener('diemv:stop', arrive, { once: true });

// ── «Graba tu respuesta» / «También puedes subir un audio»: the recording pop-up if they already left their email
//    (it opens over this screen), else back to the world to pick a city first ──
document.querySelectorAll('[data-join-audio]').forEach((button) => button.addEventListener('click', () => {
  const city = document.body.dataset.joined || config.joinedPlace;
  if (city) {
    document.dispatchEvent(new CustomEvent('diemv:audio', { detail: { city } }));
    return;
  }
  cura.close();
  document.dispatchEvent(new CustomEvent('diemv:go', { detail: { id: 'mapa', focusCity: true } }));
}));

// ── stats: clicks out (Spotify, YouTube, socials, tickets, the song) and the sponsor ──
document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-track]');
  if (link) track('click', null, { subject: link.dataset.track });
  const sponsor = e.target.closest('[data-sponsor]');
  if (sponsor) track('sponsor_click', null, { sponsor_id: Number(sponsor.dataset.sponsor) });
});

