@extends('mail.layout')

@section('heading', $mailing->heading)

@section('body')
  @foreach ($mailing->paragraphs() as $paragraph)
    <p style="margin:0 0 14px;font-size:16px;line-height:1.5;">{{ $paragraph }}</p>
  @endforeach
@endsection

@if ($mailing->button_label && $mailing->button_url)
  @section('button')
    @include('mail.partials.button', ['url' => $mailing->button_url, 'label' => $mailing->button_label])
  @endsection
@endif
