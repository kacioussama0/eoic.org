@extends('blog-layout.app')
@section('title',$user->name)

@section('content')

    <x-page-header :title="$user->name"/>

    <div class="container-lg py-4 py-lg-5">
        <x-post-list :posts="$userPosts"/>
    </div>

@endsection
