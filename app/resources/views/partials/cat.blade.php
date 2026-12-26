{{-- A cat in a balaclava holding the «Shh» sign: the anonymous narrators (wireframe screen 3; «gatitos con
     pasamontañas» in the meeting). $art picks one of the five illustrations in config/cats.php.
     Its mouth follows the voice: the half-open and open patches fade in with --open (0–1, set by the player
     from the voice's volume) × --k (each cat its own amount). The sign's text is HTML, so Textos can change it. --}}
@php($cat = config('cats.'.$art))
<div class="cat {{ $class ?? '' }}" style="--k: {{ $k ?? 1 }}; --d: {{ $delay ?? 0 }}s" aria-hidden="true">
  <img class="cat-art" src="{{ asset("images/cats/cat-{$art}.webp") }}" alt="" width="{{ $cat['width'] }}" height="{{ $cat['height'] }}" decoding="async">
  @foreach (['half', 'open'] as $mouth)
    <img class="cat-mouth cat-{{ $mouth }}" src="{{ asset("images/cats/cat-{$art}-{$mouth}.webp") }}" alt="" decoding="async"
         style="left: {{ $cat['mouth'][0] }}%; top: {{ $cat['mouth'][1] }}%; width: {{ $cat['mouth'][2] }}%">
  @endforeach
  <span class="cat-sign" style="left: {{ $cat['sign'][0] }}%; top: {{ $cat['sign'][1] }}%; width: {{ $cat['sign'][2] }}%; height: {{ $cat['sign'][3] }}%; --tilt: {{ $cat['tilt'] }}deg; --sw: {{ $cat['sign'][2] }}">{{ $sign }}</span>
</div>
