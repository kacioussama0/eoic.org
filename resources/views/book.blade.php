@extends('blog-layout.app')
@section('title',$magazine->title())

@section('content')

    <x-page-header :title="$magazine->title()" :crumbs="[[__('home.magazines'), localized_url('books')]]">
        <p class="page-banner__facts"><time datetime="{{$magazine->created_at->toDateString()}}">{{$magazine->created_at->translatedFormat('F Y')}}</time></p>
        {{-- data-open: the magazine opens as soon as its page does. --}}
        <a class="shelf__read" href="{{$magazine->bookUrl()}}" data-open data-magazine="{{$magazine->bookUrl()}}" data-title="{{$magazine->title()}}" data-share="{{$magazine->shortUrl()}}"><iconify-icon icon="ph:book-open-text-light"></iconify-icon> {{__('home.read-issue')}}</a>
        @if($magazine->coverUrl())
            <x-slot:media>
                <div class="page-banner__photo"><img {{photo_attributes($magazine->thumbnail(),'300px')}} alt="{{$magazine->title()}}"></div>
            </x-slot:media>
        @endif
    </x-page-header>
    <x-magazine-reader/>

    <div class="container-lg py-4 py-lg-5">
        <x-share :title="$magazine->title()" :url="$magazine->shortUrl()"/>

        @if(count($others))
            <section class="my-5" aria-labelledby="others-title">
                <h2 class="h3 mb-4" id="others-title">{{__('seo.reader.others')}}</h2>
                <div class="book-grid book-grid--compact">
                    @foreach($others as $other)
                        <x-magazine :magazine="$other"/>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

@endsection
