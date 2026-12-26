@extends('layouts.page')

@section('title', $t['beats.title'])
@section('robots', 'noindex')
@section('body', 'is-dark')
@section('back', '#musica')

@section('content')
  <div class="beats">
    @if ($isOpen || ! $hasPassword)
      @include('partials.candado', ['open' => $isOpen])
      <h1>{{ $t['beats.title'] }}</h1>
    @endif

    @if ($isOpen)
      @if ($beats->isEmpty())
        <p>Pronto.</p>
      @else
        <ol class="beats-list">
          @foreach ($beats as $beat)
            <li class="beat" data-src="{{ $beat->audioUrl() }}">
              <button type="button" aria-label="Escuchar {{ $beat->title }}"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 2.5v11l9-5.5z"/></svg></button>
              <b>{{ $beat->title }}</b>
              <span class="beat-time"></span>
              <input type="range" min="0" max="1000" value="0" aria-label="Avance de {{ $beat->title }}" disabled>
            </li>
          @endforeach
        </ol>
      @endif
    @elseif (! $hasPassword)
      <p>Pronto.</p>
    @else
      <form class="beats-lock" method="post" action="{{ route('beats.unlock') }}">
        @csrf
        <!-- the field lies over the whole padlock, unseen: tap the lock and type, and the holes show it -->
        <div class="beats-holes">
          @include('partials.candado')
          <input id="beatsPassword" name="password" type="text" pattern="[A-Za-z0-9]{6}" maxlength="6" autocomplete="off" autocapitalize="characters" autocorrect="off" spellcheck="false" required autofocus
                 aria-describedby="beatsError" @error('password') aria-invalid="true" @enderror>
        </div>
        <h1>{{ $t['beats.title'] }}</h1>
        <label for="beatsPassword">{{ $t['beats.prompt'] }}</label>
        <p class="beats-error" id="beatsError" role="alert">@error('password'){{ $message }}@enderror</p>
        <button class="btn" type="submit">Entrar</button>
      </form>
    @endif
  </div>
@endsection
