@extends('mail.layout')

@section('heading', 'Gracias por ser parte de esto.')

@section('body')
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">{{ $place }} ya está en el mapa. Si llevamos el show a tu ciudad, te enteras primero: noticias del show y acceso anticipado.</p>
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Y cuando esté listo, te llega el «Recetario de curas para el desamor»: un compilado escrito con lo que nos manden.</p>
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Si todavía no nos mandaste tu audio, aún estás a tiempo: ¿tienes la cura para el desamor? Un consejo, una historia o una frase que te hubiera gustado escuchar cuando te rompieron el corazón.</p>
@endsection

@section('button')
  @include('mail.partials.button', ['url' => route('home').'#mensajes', 'label' => 'Envía tu audio'])
@endsection
