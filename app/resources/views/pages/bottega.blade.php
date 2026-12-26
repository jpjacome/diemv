@extends('layouts.page')

@section('title', $t['bottega.title'])
@section('description', $t['bottega.title'])
@section('body', 'is-wide')

@section('content')
  <div class="bottega-head">
    @include('partials.bolsa')
    <h1>{{ $t['bottega.title'] }}</h1>
  </div>
  @if ($products->isEmpty())
    <p>Pronto.</p>
  @else
    <ul class="products">
      @foreach ($products as $product)
        <li class="product">
          <div class="product-photo">
            @if ($product->photoUrl())
              <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" loading="lazy">
            @else
              @include('partials.bolsa')
            @endif
          </div>
          <div class="product-text">
            <h2>{{ $product->name }}</h2>
            <p class="product-price">{{ $product->priceLabel() }}</p>
            @if ($product->description)
              <p>{!! nl2br(e($product->description)) !!}</p>
            @endif
            @if ($product->whatsappUrl())
              <a class="btn" href="{{ $product->whatsappUrl() }}" target="_blank" rel="noopener">{{ $t['bottega.buy'] }}</a>
            @endif
          </div>
        </li>
      @endforeach
    </ul>
  @endif
@endsection
