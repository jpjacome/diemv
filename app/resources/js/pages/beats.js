// «DIEM V Beats»: the password is typed in the padlock's holes, two characters in each, and sends itself at the sixth;
// then each beat has its own player, one at a time.
const password = document.getElementById('beatsPassword');
if (password) {
  const slots = [...document.querySelectorAll('.candado-slot')];
  const draw = () => slots.forEach((slot, k) => {
    slot.querySelector('text').textContent = password.value[k] ?? '';
    slot.classList.toggle('is-next', k === password.value.length && document.activeElement === password);
  });
  const toEnd = () => password.setSelectionRange(password.value.length, password.value.length);   // the caret can't be seen
  password.addEventListener('input', () => {
    password.value = password.value.replace(/[^a-z0-9]/gi, '').slice(0, 6).toUpperCase();
    toEnd();
    draw();
    if (password.value.length === 6) password.form.requestSubmit();
  });
  for (const type of ['focus', 'blur', 'click']) password.addEventListener(type, () => { toEnd(); draw(); });
  draw();
}

const PLAY = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg>';
const PAUSE = '<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 2.5h3.2v11H3.5zM9.3 2.5h3.2v11H9.3z"/></svg>';
const clock = (s) => `${Math.floor(s / 60)}:${String(Math.floor(s % 60)).padStart(2, '0')}`;

const players = [...document.querySelectorAll('.beat')].map((row) => {
  const audio = new Audio();
  audio.preload = 'none';
  const button = row.querySelector('button'), seek = row.querySelector('input'), time = row.querySelector('.beat-time');
  const name = row.querySelector('b').textContent;

  button.addEventListener('click', () => {
    if (!audio.paused) { audio.pause(); return; }
    players.forEach((other) => other !== audio && other.pause());
    if (!audio.src) audio.src = row.dataset.src;
    audio.play().catch(() => { time.textContent = 'No cargó'; });
  });
  audio.addEventListener('play', () => { button.innerHTML = PAUSE; button.setAttribute('aria-label', `Pausar ${name}`); row.classList.add('is-playing'); });
  audio.addEventListener('pause', () => { button.innerHTML = PLAY; button.setAttribute('aria-label', `Escuchar ${name}`); row.classList.remove('is-playing'); });
  audio.addEventListener('loadedmetadata', () => { seek.disabled = !Number.isFinite(audio.duration); });
  audio.addEventListener('timeupdate', () => {
    if (!Number.isFinite(audio.duration)) return;
    const done = audio.currentTime / audio.duration;
    seek.value = done * 1000;
    seek.style.setProperty('--done', `${done * 100}%`);
    time.textContent = `${clock(audio.currentTime)} / ${clock(audio.duration)}`;
  });
  audio.addEventListener('ended', () => { audio.currentTime = 0; });
  seek.addEventListener('input', () => { if (Number.isFinite(audio.duration)) audio.currentTime = (seek.value / 1000) * audio.duration; });
  return audio;
});
