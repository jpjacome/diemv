// The pop-up after the email, «¿Tienes la cura para el desamor?» (team, 2026-12-10; copy from their «03 · Conexión emocional y cocreación», 2026-12-16):
// listen to a few approved voices (skippable) → record or upload (max 30 s) → voice release → send →
// «Ahora eres parte de esto.» with the days left and a share button.
import { $, config, getJSON, pad2, reduced, send, track } from './shared.js';

const dialog = $('#audio');
const MAX_SEC = 30;
let city = null, sent = false;

document.addEventListener('diemv:audio', (e) => {
  city = e.detail.city;
  dialog.querySelectorAll('[data-city]').forEach((el) => { el.textContent = city; });
  openAudio();
});

function openAudio() {
  showView(sent ? 'done' : 'record');
  if (!dialog.open) dialog.showModal();
  if (!sent) loadVoices();
}
function closeAudio() {
  stopVoice();
  if (recorder?.state === 'recording') recorder.stop();
  playback.pause();
  dialog.close();
}
function showView(name) {
  dialog.querySelectorAll('.audio-view').forEach((v) => { v.hidden = v.dataset.view !== name; });
}
dialog.addEventListener('click', (e) => {
  if (e.target === dialog || e.target.closest('[data-close]')) closeAudio();   // a click on the backdrop closes it too
});
dialog.addEventListener('cancel', () => { stopVoice(); if (recorder?.state === 'recording') recorder.stop(); });

// ── 1 · listen to others: approved voices only, with their place and nothing else ──
const PLAY = '<svg viewBox="0 0 16 16"><path d="M4 2.5v11l9-5.5z"/></svg>';
const PAUSE = '<svg viewBox="0 0 16 16"><path d="M3.5 2.5h3.2v11H3.5zM9.3 2.5h3.2v11H9.3z"/></svg>';
const BARS = 34;
const fmtSec = (x) => `${Math.floor(x / 60)}:${pad2(Math.floor(x % 60))}`;
let voices = [], voicesLoaded = false;
const player = new Audio();
player.preload = 'none';
let playing = null;

// the music at the bottom waits while a voice plays or records here, and the voices stop when they go back to the music
const voice = (source, on) => document.dispatchEvent(new CustomEvent('diemv:voice', { detail: { source, on } }));
player.addEventListener('play', () => voice('others', true));
for (const end of ['pause', 'ended']) player.addEventListener(end, () => voice('others', false));
document.addEventListener('diemv:music', () => { stopVoice(); if (!playback.paused) playback.pause(); });

async function loadVoices() {
  if (voicesLoaded) return;
  voicesLoaded = true;
  try {
    ({ voices } = await getJSON(config.routes.voices));
  } catch {
    voices = [];
  }
  if (!voices.length) return;                 // nothing approved yet: straight to recording
  $('#voices').innerHTML = voices.map((v, k) => {
    let seed = v.id * 9301 + 49297;
    const rnd = () => ((seed = (seed * 9301 + 49297) % 233280) / 233280);
    const bars = Array.from({ length: BARS }, (_, i) => `<i style="--h:${Math.round(18 + 82 * Math.abs(Math.sin(i * 0.55 + k)) * (0.45 + rnd() * 0.55))}%"></i>`).join('');
    return `<li class="voice" data-k="${k}">
      <button type="button" aria-label="Escuchar la voz de ${v.place.replace(/"/g, '&quot;')}">${PLAY}</button>
      <div class="voice-body"><span class="voice-city"></span><span class="wave">${bars}</span></div>
      <span class="voice-time mono">${v.duration ? fmtSec(v.duration) : ''}</span>
    </li>`;
  }).join('');
  $('#voices').querySelectorAll('.voice-city').forEach((el, k) => { el.textContent = voices[k].place; });
  $('#listen').hidden = false;
}

function stopVoice() {
  if (!playing) return;
  player.pause();
  cancelAnimationFrame(playing.raf);
  const li = playing.li;
  li.classList.remove('is-playing');
  li.querySelector('button').innerHTML = PLAY;
  li.querySelectorAll('.wave i').forEach((b) => b.classList.remove('on'));
  const v = voices[+li.dataset.k];
  li.querySelector('.voice-time').textContent = v.duration ? fmtSec(v.duration) : '';
  playing = null;
}

$('#voices').addEventListener('click', (e) => {
  const li = e.target.closest('button') && e.target.closest('.voice');
  if (!li) return;
  const same = playing?.li === li;
  stopVoice();
  if (same) return;
  const v = voices[+li.dataset.k], bars = li.querySelectorAll('.wave i');
  li.classList.add('is-playing');
  li.querySelector('button').innerHTML = PAUSE;
  playing = { li };
  player.src = v.url;
  player.play().then(() => track('play', v.id)).catch(() => stopVoice());
  const step = () => {
    const total = player.duration || v.duration || 1;
    const k = Math.min(player.currentTime / total, 1);
    bars.forEach((b, i) => b.classList.toggle('on', i / BARS < k));
    li.querySelector('.voice-time').textContent = fmtSec(Math.max(0, total - player.currentTime));
    if (playing?.li === li) playing.raf = requestAnimationFrame(step);
  };
  playing.raf = requestAnimationFrame(step);
});
player.addEventListener('ended', stopVoice);

$('#skipListen').addEventListener('click', () => {
  stopVoice();
  $('#listen').classList.add('is-done');
  $('#yours').scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
  $('#recBtn').focus({ preventScroll: true });
});

// ── 2 · your audio: record in the browser (MediaRecorder) or upload a file ──
const recBtn = $('#recBtn'), recBar = $('#recBar'), recTime = $('#recTime'), playback = $('#recPlayback'), recMsg = $('#recMsg');
let recorder = null, stream = null, audio = null, audioSeconds = null, recStart = 0, recRaf = 0;

playback.addEventListener('play', () => voice('yours', true));
playback.addEventListener('pause', () => voice('yours', false));

function setAudio(blob, seconds) {
  audio = blob;
  audioSeconds = seconds;
  if (playback.src) URL.revokeObjectURL(playback.src);
  playback.src = URL.createObjectURL(blob);
  playback.hidden = false;
  recBtn.querySelector('span').textContent = 'Grabar de nuevo';
  updateSend();
}
function updateSend() { $('#sendAudio').disabled = !(audio && $('#voiceOk').checked); }
$('#voiceOk').addEventListener('change', updateSend);

recBtn.addEventListener('click', async () => {
  if (recorder?.state === 'recording') { recorder.stop(); return; }
  recMsg.textContent = '';
  stopVoice();
  if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
    recMsg.textContent = 'Tu navegador no puede grabar. Puedes subir un archivo de audio.';
    return;
  }
  try {
    stream = await navigator.mediaDevices.getUserMedia({ audio: true });
  } catch {
    recMsg.textContent = 'No pudimos usar tu micrófono. Puedes subir un archivo de audio.';
    return;
  }
  voice('rec', true);
  const chunks = [];
  recorder = new MediaRecorder(stream);
  recorder.ondataavailable = (e) => e.data.size && chunks.push(e.data);
  recorder.onstop = () => {
    voice('rec', false);
    cancelAnimationFrame(recRaf);
    stream.getTracks().forEach((t) => t.stop());
    recBtn.classList.remove('is-rec');
    recBtn.querySelector('span').textContent = 'Grabar';
    const seconds = Math.min((performance.now() - recStart) / 1000, MAX_SEC);
    if (chunks.length) setAudio(new Blob(chunks, { type: recorder.mimeType }), seconds);
  };
  recorder.start();
  recStart = performance.now();
  recBtn.classList.add('is-rec');
  recBtn.querySelector('span').textContent = 'Detener';
  const step = (now) => {
    const sec = (now - recStart) / 1000;
    recBar.style.width = `${Math.min(sec / MAX_SEC, 1) * 100}%`;
    recTime.textContent = `${fmtSec(Math.min(sec, MAX_SEC))} / ${fmtSec(MAX_SEC)}`;
    if (sec >= MAX_SEC) recorder.stop(); else recRaf = requestAnimationFrame(step);
  };
  recRaf = requestAnimationFrame(step);
});

$('#recFile').addEventListener('change', (e) => {
  const file = e.target.files[0];
  e.target.value = '';
  if (!file) return;
  recMsg.textContent = '';
  if (!file.type.startsWith('audio/')) { recMsg.textContent = 'Ese archivo no es un audio.'; return; }
  if (file.size > 10 * 1024 * 1024) { recMsg.textContent = 'El archivo pesa más de 10 MB.'; return; }
  const probe = new Audio(URL.createObjectURL(file));
  probe.addEventListener('loadedmetadata', () => {
    URL.revokeObjectURL(probe.src);
    if (probe.duration > MAX_SEC + 0.5) { recMsg.textContent = `Tu audio dura más de ${MAX_SEC} segundos. Recórtalo o graba uno nuevo.`; return; }
    recBar.style.width = `${Math.min(probe.duration / MAX_SEC, 1) * 100}%`;
    recTime.textContent = `${fmtSec(probe.duration)} / ${fmtSec(MAX_SEC)}`;
    setAudio(file, probe.duration);
  });
  probe.addEventListener('error', () => { recMsg.textContent = 'No pudimos leer ese audio. Prueba con otro.'; });
});

// ── 3 · send: Laravel keeps it privately as «Por revisar»; nothing plays until DIEM V approves it ──
const sendBtn = $('#sendAudio');
sendBtn.addEventListener('click', async () => {
  if (!audio) return;
  sendBtn.disabled = true;
  sendBtn.firstChild.textContent = 'Enviando… ';
  recMsg.textContent = '';
  const body = new FormData();
  const ext = (audio.type.split('/')[1] || 'webm').split(';')[0];
  body.append('audio', audio, audio.name || `audio.${ext}`);
  if (audioSeconds) body.append('duration', audioSeconds.toFixed(2));
  body.append('voice_release', '1');
  try {
    await send(config.routes.audios, body);
    sent = true;
    playback.pause();
    showView('done');
  } catch (err) {
    recMsg.textContent = err.message;
    sendBtn.disabled = false;
  } finally {
    sendBtn.firstChild.textContent = 'Enviar mi audio ';
  }
});

// «Comparte con alguien de tu ciudad»: the phone's share sheet, or copy the link
$('#share').addEventListener('click', async () => {
  const url = location.origin + location.pathname;
  const text = config.shareText.replace('{ciudad}', city || 'nuestra ciudad');   // editable in the admin («Textos»)
  try {
    if (navigator.share) {
      await navigator.share({ title: 'DIEM V · Construcción', text, url });
    } else {
      await navigator.clipboard.writeText(`${text} ${url}`);
      const label = $('#share span');
      label.textContent = 'Enlace copiado ✓';
      setTimeout(() => { label.textContent = 'Comparte con alguien de tu ciudad'; }, 2200);
    }
    track('share');
  } catch { /* share sheet closed */ }
});
