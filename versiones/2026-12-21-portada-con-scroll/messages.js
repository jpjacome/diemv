// ④ «Mensajes anónimos» (wireframe screen 3): a player for the approved voices (only their place, never a name),
// and the cats in balaclavas around it move their mouths with the voice (Web Audio: the volume of each frame opens
// the mouths, CSS does the drawing). Also: «Envía tu audio», the clicks out and the sponsor's views and clicks.
import { $, config, getJSON, pad2, reduced, track } from './shared.js';

const section = $('#mensajes');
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

function show(k) {
  at = (k + voices.length) % voices.length;
  const v = voices[at];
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
  section.classList.add('is-talking');
  playBtn.innerHTML = PAUSE;
  playBtn.setAttribute('aria-label', 'Pausar');
  requestAnimationFrame(talk);
});
audio.addEventListener('pause', () => stop());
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

// the pop-up has its own voices: never two at once
document.addEventListener('diemv:audio', () => { if (!audio.paused) stop(); });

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
  section.style.setProperty('--open', (reduced ? Math.min(open, 0.4) : open).toFixed(3));
  requestAnimationFrame(talk);
}

// ── «Graba tu respuesta» / «También puedes subir un audio»: straight to the pop-up if they already left their
//    email, else to the city first ──
document.querySelectorAll('[data-join-audio]').forEach((button) => button.addEventListener('click', () => {
  const city = document.body.dataset.joined || config.joinedPlace;
  if (city) {
    document.dispatchEvent(new CustomEvent('diemv:audio', { detail: { city } }));
    return;
  }
  $('#mapa').scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' });
  setTimeout(() => document.dispatchEvent(new CustomEvent('diemv:focus-city')), 700);
}));

// ── stats: clicks out (Spotify, YouTube, socials, tickets, the song) and the sponsor ──
document.addEventListener('click', (e) => {
  const link = e.target.closest('[data-track]');
  if (link) track('click', null, { subject: link.dataset.track });
  const sponsor = e.target.closest('[data-sponsor]');
  if (sponsor) track('sponsor_click', null, { sponsor_id: Number(sponsor.dataset.sponsor) });
});

const billboard = $('[data-sponsor]');
if (billboard) {
  // one view per visit, once at least half of the billboard has been on screen
  new IntersectionObserver(([e], io) => {
    if (!e.isIntersecting) return;
    track('sponsor_view', null, { sponsor_id: Number(billboard.dataset.sponsor) });
    io.disconnect();
  }, { threshold: 0.5 }).observe(billboard);
}
