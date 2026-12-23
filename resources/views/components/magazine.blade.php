{{-- Opens the magazine in a modal; without scripts the link leads to its page. --}}
@props(['magazine'])
@php $cover = $magazine->coverUrl(); @endphp
<a class="book" href="{{$magazine->url()}}" data-magazine="{{$magazine->bookUrl()}}" data-title="{{$magazine->title()}}" data-share="{{$magazine->shortUrl()}}">
    <span class="book__cover @if(!$cover) book__cover--empty pattern-bg @endif">
        <img @if($cover) {{photo_attributes($magazine->thumbnail(),'240px')}} @else src="{{asset('assets/imgs/logo-white.svg')}}" @endif alt="" loading="lazy">
    </span>
    <span class="book__title">{{$magazine->title()}}</span>
    <span class="book__action"><iconify-icon icon="ph:book-open-text-light"></iconify-icon> {{__('home.browse')}}</span>
</a>
<x-magazine-reader/>
