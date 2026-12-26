{{-- A talking head (JPJ 2026-12-21, replacing the cats; exploraciones/2026-12-21-cabezas-y-ladrillo/ronda-5): a
     plain body and a head made of two bricks. Grey while it's silent; the one speaking (messages.js puts
     .is-speaking on it, one per message) turns red and its top brick lifts on its back corner with the voice
     (--open, 0–1, from the volume, × --k), showing the holes of the brick under it. The body is drawn here, flat. --}}
<div class="head {{ $class ?? '' }}" style="--k: {{ $k ?? 1 }}; --d: {{ $delay ?? 0 }}s; --body: {{ $body ?? '#8f8d8b' }}" aria-hidden="true">
  <svg class="head-body" viewBox="0 0 130 60" preserveAspectRatio="none"><path d="M0 60C2 22 30 2 65 2s63 20 65 58z"/></svg>
  <img class="head-low" src="{{ asset('images/cabezas/abajo.webp') }}" alt="" width="538" height="566" decoding="async">
  <img class="head-top" src="{{ asset('images/cabezas/arriba.webp') }}" alt="" width="538" height="566" decoding="async">
</div>
