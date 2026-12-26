{{-- «Bottega»: a floating button on every screen, like a chat's (meeting 2026-12-21). Its message shows for a moment and
     again when you point at it (resources/js/landing/bag.js). Takes $t (SiteCopy). --}}
<a class="bag" id="bag" href="{{ route('bottega') }}" aria-label="{{ $t['bottega.bubble'] }}">
  <span class="bag-bubble" aria-hidden="true">{{ $t['bottega.bubble'] }}</span>
  <span class="bag-circle">@include('partials.bolsa')</span>
</a>
