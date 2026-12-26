@extends('layouts.page')

@section('title', 'Listo')
@section('robots', 'noindex')

@section('content')
  <h1>Listo. Ya no te escribimos.</h1>
  <p>No vas a recibir más correos de DIEM V · Construcción. Tu ciudad sigue en el mapa.</p>
  <p>Si quieres que borremos también tus datos, mira cómo en <a href="{{ route('privacy') }}">privacidad</a>.</p>
  <a class="btn" href="{{ route('home') }}">Volver a la construcción →</a>
@endsection
