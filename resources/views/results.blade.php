@extends('blog-layout.app')

@section('content')

    <div class="container-lg py-4 py-lg-5">
        <h1 class="mb-4 fs-2">{{__('home.results-for')}} "{{$word}}"</h1>
        @if($posts->total())
            <p>{{__('home.search-count', ['count' => $posts->total()])}}</p>
            <x-post-list :posts="$posts"/>
        @else
            <p class="mb-4">{{__('home.no-results')}}</p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#search">{{__('home.search-again')}}</button>
        @endif
    </div>

@endsection
