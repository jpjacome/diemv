@extends('mail.layout')

@section('kicker', 'La cura para el desamor')
@section('heading', 'Tu voz está en el show.')

@section('body')
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Escogimos tu audio: tu voz va a ser parte del show de DIEM V.</p>
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Gracias por compartir tu cura para el desamor. Esto también es tuyo.</p>
@endsection

@section('button')
  @include('mail.partials.button', ['url' => route('home'), 'label' => 'Ver la construcción'])
@endsection
