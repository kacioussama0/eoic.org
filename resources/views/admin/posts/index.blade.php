@extends('admin.layouts.app')
@section('title',__('forms.articles'))

@section('content')

    <x-admin.toolbar :create="route('posts.create')" :label="__('forms.add-articles')">
        <a href="{{url('admin/junk')}}" class="btn btn-outline-secondary"><iconify-icon icon="ph:trash"></iconify-icon> {{__('forms.deleted-articles')}}</a>
        <form action="{{route('posts.search')}}" method="GET" role="search" class="admin-search">
            <iconify-icon icon="ph:magnifying-glass"></iconify-icon>
            <input type="search" name="title" value="{{request('title')}}" placeholder="{{__('admin.search')}}" aria-label="{{__('admin.search')}}">
            <button class="btn btn-primary">{{__('home.search')}}</button>
            @if(request('title'))<a href="{{route('posts.index')}}" class="btn btn-link">{{__('admin.all')}}</a>@endif
        </form>
    </x-admin.toolbar>

    <x-admin.table :records="$posts" :empty="request('title') ? __('admin.no-match', ['word' => request('title')]) : null"
                   :columns="[__('forms.title') => 'is-wide', __('forms.category') => '', __('admin.languages') => '', __('forms.published') => '', __('admin.date') => '']">
        @foreach($posts as $post)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$post->image"/><a href="{{route('posts.edit',$post)}}" dir="auto">{{$post->titleIn('ar') ?? $post->title}}</a></div></td>
                <td>{{$post->category?->name}}</td>
                <td><x-admin.languages :record="$post"/></td>
                <td><x-admin.status :on="$post->is_published == 'on'"/></td>
                <td><x-admin.date :value="$post->created_at"/></td>
                <x-admin.actions :name="$post->titleIn('ar') ?? $post->title" :view="$post->url()" :edit="route('posts.edit',$post)" :delete="route('posts.destroy',$post)" :note="__('admin.trash')"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
