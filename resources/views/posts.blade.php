@extends('blog-layout.app')

@section('content')

    <x-page-header :title="__('seo.posts.title')"/>

    <div class="container-lg py-4 py-lg-5">
        <x-post-filter current="all"/>
        <x-post-list :posts="$posts"/>
        <x-topics :topics="$topics" :title="__('seo.topics')"/>
    </div>

@endsection
