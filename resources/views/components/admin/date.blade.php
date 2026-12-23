@props(['value'])
@if($value)
    <time datetime="{{$value->toIso8601String()}}" title="{{$value->format('Y-m-d H:i')}}">{{$value->translatedFormat('j M Y')}}</time>
@endif
