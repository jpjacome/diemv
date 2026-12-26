{{-- The brick as a padlock: a shackle on top and its three holes to the front (whiteboard, meeting 2026-12-21). Closed,
     the password is typed in the holes, two characters in each (JPJ 2026-12-26). --}}
<svg @class(['candado', 'is-open' => $open ?? false]) viewBox="0 0 320 300" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="barro" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#d4512b"/><stop offset="1" stop-color="#ae3613"/></linearGradient>
    <linearGradient id="metal" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#5b5b5b"/><stop offset=".45" stop-color="#8d8d8d"/><stop offset="1" stop-color="#474747"/></linearGradient>
    <filter id="grano" x="0" y="0" width="1" height="1"><feTurbulence type="fractalNoise" baseFrequency=".9" numOctaves="2" seed="4" result="n"/><feColorMatrix in="n" values="0 0 0 0 .2  0 0 0 0 .06  0 0 0 0 .02  0 0 0 1.1 -.42"/><feComposite in2="SourceGraphic" operator="in"/><feMerge><feMergeNode in="SourceGraphic"/><feMergeNode/></feMerge></filter>
  </defs>
  {{-- the right leg goes deep into the brick: open, the ring slides up and only the left one comes out --}}
  <path class="candado-arco" d="M54 156V96a74 74 0 0 1 74-74h64a74 74 0 0 1 74 74v140" fill="none" stroke="url(#metal)" stroke-width="24"/>
  <g filter="url(#grano)"><rect x="20" y="140" width="280" height="146" rx="5" fill="url(#barro)"/></g>
  <path d="M22 142h276" stroke="#e88263" stroke-width="3" opacity=".7"/>
  @foreach ([75, 160, 245] as $hole => $x)
    <circle cx="{{ $x }}" cy="213" r="36" fill="#3a1408"/><path d="M{{ $x - 34 }} 224a36 36 0 0 0 68 0" fill="none" stroke="#e88263" stroke-width="2.5" opacity=".45"/>
    @unless ($open ?? false)
      {{-- two characters of the password in each hole (beats.js writes them) --}}
      @foreach ([-14, 14] as $side => $dx)
        <g class="candado-slot" data-slot="{{ $hole * 2 + $side }}"><path d="M{{ $x + $dx - 9 }} 229h18"/><text x="{{ $x + $dx }}" y="223" text-anchor="middle"></text></g>
      @endforeach
    @endunless
  @endforeach
</svg>
