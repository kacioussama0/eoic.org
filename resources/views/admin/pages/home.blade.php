@extends('admin.layouts.app')
@section('title',__('forms.statistics'))

@section('content')

    @php
        $totals = [
            [__('forms.articles'), $posts, route('posts.index'), 'article'],
            [__('forms.magazines'), $magazines, route('magazines.index'), 'book'],
            [__('forms.videos'), $videos, route('videos.index'), 'video-camera'],
            [__('forms.messages'), $messages, route('messages.index'), 'envelope-simple-light'],
            [__('home.categories'), $categories, route('categories.index'), 'folder'],
            [__('forms.tags'), $tags, route('tags.index'), 'tag'],
            [__('forms.latest-news'), $latest_news, route('news.index'), 'megaphone'],
            [__('forms.projects'), $projects, route('projects.index'), 'money'],
        ];

        if(auth()->user()->type == 'super_admin')
            $totals[] = [__('forms.members'), $users, route('users.index'), 'users-three-fill'];
    @endphp

    <section aria-labelledby="add-title">
        <h2 class="admin-heading" id="add-title">{{__('admin.add')}}</h2>
        <div class="admin-toolbar">
            <a href="{{route('posts.create')}}" class="btn btn-primary"><iconify-icon icon="ph:plus"></iconify-icon> {{__('forms.add-articles')}}</a>
            <a href="{{route('magazines.create')}}" class="btn btn-outline-primary"><iconify-icon icon="ph:plus"></iconify-icon> {{__('forms.add-magazines')}}</a>
            <a href="{{route('videos.create')}}" class="btn btn-outline-primary"><iconify-icon icon="ph:plus"></iconify-icon> {{__('forms.add-video')}}</a>
        </div>
    </section>

    <section aria-labelledby="overview-title">
        <h2 class="admin-heading" id="overview-title">{{__('admin.overview')}}</h2>
        <ul class="totals">
            @foreach($totals as [$name, $total, $link, $icon])
                <li><a href="{{$link}}"><iconify-icon icon="ph:{{$icon}}"></iconify-icon><span>{{$name}}</span><strong>{{$total}}</strong></a></li>
            @endforeach
        </ul>
    </section>

@endsection
