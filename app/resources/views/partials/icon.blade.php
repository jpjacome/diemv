{{-- Line icons in one style for the social links and the music buttons (drawn here: no icon library). --}}
<svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
  @switch($name)
    @case('spotify')
      <circle cx="12" cy="12" r="9.5"/><path d="M7 9.4c3.4-1 7-.7 10 .9M7.6 12.5c2.8-.8 5.7-.5 8.1.8M8.3 15.4c2.2-.6 4.3-.4 6.2.6"/>
      @break
    @case('youtube')
      <rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/><path class="fill" d="m10 9 5 3-5 3z"/>
      @break
    @case('instagram')
      <rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle class="fill" cx="17" cy="7" r="1.1"/>
      @break
    @case('tiktok')
      <path d="M13 3.5v11.2a3.3 3.3 0 1 1-3.3-3.3M13 3.5c.4 2.6 2.2 4.4 5 4.6"/>
      @break
    @case('ticket')
      <path d="M3.5 7.5h17v3a1.6 1.6 0 0 0 0 3v3h-17v-3a1.6 1.6 0 0 0 0-3z"/><path d="M14.5 7.5v9" stroke-dasharray="1.6 1.8"/>
      @break
  @endswitch
</svg>
