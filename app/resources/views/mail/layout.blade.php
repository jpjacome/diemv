{{-- Every email to a fan: the brand's red bar, a kicker, a heading, the body, an optional button, the footer. --}}
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#ececec;font-family:Helvetica,Arial,sans-serif;color:#474747;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#ececec;padding:32px 12px;">
    <tr><td align="center">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;">
        <tr><td style="background:#ce441f;padding:22px 28px;color:#ececec;font-weight:bold;font-size:22px;letter-spacing:-0.5px;">DIEM V</td></tr>
        <tr><td style="padding:30px 28px 10px;">
          <p style="margin:0 0 6px;font-size:11px;letter-spacing:3px;text-transform:uppercase;font-weight:bold;color:#bb3e18;">@yield('kicker', 'Construcción')</p>
          <h1 style="margin:0 0 16px;font-size:28px;line-height:1.1;color:#474747;">@yield('heading')</h1>
          @yield('body')
          @hasSection('button')
            <p style="margin:0 0 30px;">@yield('button')</p>
          @else
            <p style="margin:0 0 16px;"></p>
          @endif
        </td></tr>
        <tr><td style="padding:16px 28px 24px;border-top:1px solid #e3e3e3;font-size:12px;line-height:1.5;color:#8a8a8a;">
          Recibes este correo porque dejaste tu email en la página de DIEM V · Construcción.
          @isset($unsubscribeUrl)
            <br><a href="{{ $unsubscribeUrl }}" style="color:#8a8a8a;">No quiero recibir más correos</a>
          @endisset
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
