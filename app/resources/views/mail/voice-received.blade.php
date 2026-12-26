@extends('mail.layout')

@section('kicker', 'La cura para el desamor')
@section('heading', 'Recibimos tu audio.')

@section('body')
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Gracias. Tu audio ya forma parte de los que consideraremos para el show.</p>
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Lo escuchamos antes de que suene en la página, y sale sin tu nombre: solo con tu ciudad. Si usamos tu voz en el show, te avisamos por aquí.</p>
  <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">Nos quedan {{ $days }} días para hacerlo realidad.</p>
@endsection

@section('button')
  @include('mail.partials.button', ['url' => route('home').'#mensajes', 'label' => 'Escucha los mensajes anónimos'])
@endsection
