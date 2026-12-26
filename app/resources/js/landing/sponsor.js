// The sponsor's space: a click asks «¿Quieres auspiciar? Déjanos tu correo, nos pondremos en contacto» (meeting
// 2026-12-21). The emails arrive in the admin, «Quieren auspiciar». A running sponsor's own billboard still links to it.
import { $, config, send } from './shared.js';

const dialog = $('#auspicia');
const form = $('#auspiciaForm');
const error = $('#auspiciaError');

document.addEventListener('click', (e) => {
  if (e.target.closest('[data-sponsor-ask]')) dialog.showModal();
  if (e.target.closest('[data-close-auspicia]') || e.target === dialog) dialog.close();   // the × or the dark around it
});

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const button = form.querySelector('button[type="submit"]');
  error.textContent = '';
  button.disabled = true;
  try {
    await send(config.routes.sponsorLeads, { email: form.email.value.trim(), website: form.website.value || undefined });
    form.hidden = true;
    $('#auspiciaDone').hidden = false;
  } catch (err) {
    error.textContent = err.message;
  } finally {
    button.disabled = false;
  }
});
