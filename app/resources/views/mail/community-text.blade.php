{{ $mailing->heading }}

@foreach ($mailing->paragraphs() as $paragraph)
{{ $paragraph }}

@endforeach
@if ($mailing->button_label && $mailing->button_url)
{{ $mailing->button_label }}: {{ $mailing->button_url }}

@endif
DIEM V · Construcción
No quiero recibir más correos: {{ $unsubscribeUrl }}
