// ⑤ Música: Spotify and YouTube play here, in a pop-up, instead of sending people away (JPJ 2026-12-21). Nothing
// from Spotify or YouTube loads until someone presses play: the player's iframe is made then, and removed on close
// (that also stops the music). Links that aren't a player (a search, a channel) still open in a new tab.
import { $ } from './shared.js';

const tune = $('#tune');
const frame = $('#tuneFrame');
const title = $('#tuneTitle');

function play(button) {
  const kind = button.dataset.tuneKind;
  const iframe = document.createElement('iframe');
  iframe.src = button.dataset.tune + (kind === 'youtube' ? (button.dataset.tune.includes('?') ? '&' : '?') + 'autoplay=1&rel=0' : '');
  iframe.title = button.dataset.tuneTitle;
  iframe.allow = 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture';
  iframe.allowFullscreen = true;
  iframe.loading = 'eager';
  iframe.referrerPolicy = 'strict-origin-when-cross-origin';
  frame.replaceChildren(iframe);
  frame.dataset.kind = kind;
  title.textContent = button.dataset.tuneTitle;
  if (!tune.open) tune.showModal();
}

document.addEventListener('click', (e) => {
  const button = e.target.closest('[data-tune]');
  if (button) { play(button); return; }
  if (e.target.closest('[data-close-tune]') || e.target === tune) tune.close();   // the × or the dark around it
});

tune?.addEventListener('close', () => frame.replaceChildren());
