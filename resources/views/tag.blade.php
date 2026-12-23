@extends('blog-layout.app')

@section('content')

    <x-page-header :title="$tag->name()" :crumbs="[[__('home.all-posts'), localized_url('posts')]]">
        <p>{{__('seo.tag_intro', ['name' => $tag->name(), 'site' => $settings?->display_name()])}}</p>
    </x-page-header>

    <div class="container-lg py-4 py-lg-5">
        <x-post-filter/>
        <x-post-list :posts="$posts"/>
        <x-topics :topics="$topics" :title="__('seo.related_topics')"/>
    </div>

@endsection
