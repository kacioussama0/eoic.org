@extends('blog-layout.app')
@section('title',$category->name())

@section('content')

    <x-page-header :title="$category->name()" :crumbs="[[__('home.all-posts'), localized_url('posts')]]"/>

    <div class="container-lg py-4 py-lg-5">
        <x-post-filter :current="$category->id"/>
        <x-post-list :posts="$posts"/>
    </div>

@endsection
