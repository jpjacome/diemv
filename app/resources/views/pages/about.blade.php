@extends('layouts.page')

@section('title', $t['about.title'])
@section('description', \Illuminate\Support\Str::limit($paragraphs[0] ?? '', 155))
@section('body', 'is-dark is-wide')

@section('content')
  <h1>{{ $t['about.title'] }}</h1>
  <div @class(['about', 'about--text' => $photos->isEmpty()])>
    <div class="about-text">
      @foreach ($paragraphs as $paragraph)
        <p>{{ $paragraph }}</p>
      @endforeach
      @if ($socials)
        <p class="about-links">
          @foreach ($socials as $network => $url)
            <a href="{{ $url }}" target="_blank" rel="noopener">{{ \App\Models\SiteEvent::CLICK_SUBJECTS[$network] }}</a>
          @endforeach
        </p>
      @endif
    </div>
    @if ($photos->isNotEmpty())
      <ul class="about-photos">
        @foreach ($photos as $photo)
          <li><img src="{{ $photo->url() }}" alt="{{ $photo->alt }}" loading="lazy"></li>
        @endforeach
      </ul>
    @endif
  </div>
  @include('partials.bag')
@endsection
