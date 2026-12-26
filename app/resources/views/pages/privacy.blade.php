@extends('layouts.page')

@section('title', 'Privacidad')

@section('content')
  <h1>Privacidad</h1>
  <p>Esta página es de DIEM V (Quito, Ecuador) para el proyecto «Construcción». Aquí te contamos, corto y claro, qué datos guardamos, para qué y cómo pedir que los borremos, según la Ley Orgánica de Protección de Datos Personales del Ecuador.</p>

  <h2>Qué guardamos</h2>
  <ul>
    <li><b>Tu email</b> y <b>la ciudad o el país</b> que eliges en el mapa.</li>
    <li><b>Tu audio</b>, si nos mandas uno, con su duración y la fecha en que autorizaste el uso de tu voz.</li>
    <li><b>Tu email</b>, si nos escribes para auspiciar, solo para contestarte.</li>
    <li><b>De dónde llegaste</b> a la página (por ejemplo, TikTok o Instagram), para saber qué publicaciones funcionan.</li>
    <li>Visitas, reproducciones y clics, contados sin saber quién eres: no guardamos tu dirección IP ni usamos rastreadores de terceros.</li>
  </ul>
  <p>Para ubicarte en el mapa al entrar consultamos el país de tu dirección IP en un servicio de geolocalización. No guardamos la IP.</p>

  <h2>Para qué</h2>
  <ul>
    <li>Avisarte primero si llevamos el show a tu ciudad, darte acceso anticipado y enviarte noticias y el «Recetario de curas para el desamor».</li>
    <li>Decidir a qué ciudades llevar el show (con números por ciudad, nunca por persona).</li>
    <li>Escuchar tu audio. Si lo aprobamos, suena en la página <b>sin tu nombre ni tu email</b>: solo con tu ciudad. Si lo escogemos, tu voz puede ser parte del show y de la canción, como autorizaste, y te avisamos por correo.</li>
  </ul>

  <h2>Con quién</h2>
  <p>Con nadie. No vendemos ni compartimos tus datos. Solo los usan quienes hacen el servicio posible: el servidor donde vive la página y el envío de correos.</p>

  <h2>Cuánto tiempo</h2>
  <p>Mientras dure el proyecto «Construcción», o hasta que nos pidas borrarlos.</p>

  <h2>Tus derechos</h2>
  <p>Puedes pedirnos ver, corregir o borrar tus datos, o dejar de usarlos.
    @if ($contactEmail)
      Escríbenos a <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
    @elseif ($socials)
      Escríbenos por nuestras redes ({{ collect($socials)->keys()->map(fn ($n) => \App\Models\SiteEvent::CLICK_SUBJECTS[$n])->join(', ', ' o ') }})
    @else
      Escríbenos por nuestras redes
    @endif
    desde el email con el que te registraste. Borramos tus datos y tus audios.</p>
  <p>Para dejar de recibir correos, usa el enlace «No quiero recibir más correos» al final de cualquiera de ellos.</p>

  <h2>Cookies</h2>
  <p>Solo la cookie de sesión que la página necesita para funcionar (para que tu audio quede con tu email). Ninguna de publicidad ni de terceros.</p>

  <p class="page-note">Última actualización: diciembre de 2026.</p>
@endsection
