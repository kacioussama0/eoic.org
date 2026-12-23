@props(['title', 'crumbs' => [], 'media' => null])
<div @class(['page-banner', 'page-banner--media' => $media])>
    <div class="container-lg">
        <div class="page-banner__text">
        <nav aria-label="{{__('home.you-are-here')}}">
            <a href="{{localized_url()}}">{{__('home.home')}}</a>
            <iconify-icon icon="ph:caret-right"></iconify-icon>
            @foreach($crumbs as [$name, $link])
                <a href="{{$link}}">{{$name}}</a>
                <iconify-icon icon="ph:caret-right"></iconify-icon>
            @endforeach
            <span aria-current="page">{{$title}}</span>
        </nav>
        <h1>{{$title}}</h1>
        {{$slot}}
        </div>
        {{$media}}
    </div>
</div>
