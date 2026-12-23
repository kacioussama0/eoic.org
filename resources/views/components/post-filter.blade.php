@props(['current' => null])
@php
    $categories = \App\Models\Category::allOnce()
        ->loadCount(['posts' => fn ($query) => $query->where('is_published', 'on')->readableIn()])
        ->filter(fn ($category) => $category->posts_count && filled($category->name()));
@endphp
<nav class="post-filter" aria-label="{{__('home.categories')}}">
    <a href="{{localized_url('posts')}}" @if($current === 'all') aria-current="page" @endif>{{__('home.all-posts')}}</a>
    @foreach($categories as $category)
        <a href="{{$category->url()}}" @if($current === $category->id) aria-current="page" @endif>{{$category->name()}} <small>{{$category->posts_count}}</small></a>
    @endforeach
</nav>
