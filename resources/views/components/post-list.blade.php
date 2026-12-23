@props(['posts'])
{{-- A list of articles: the first one large, the others in a grid. --}}
@php $shown = $posts->getCollection()->filter(fn ($post) => filled($post->title()))->values(); @endphp
@if(count($shown))
    <h2 class="visually-hidden">{{__('access.articles')}}</h2>
    <div class="post-lead-card"><x-article :post="$shown[0]" layout="row"/></div>
    <div class="post-grid">
        @foreach($shown->skip(1) as $post)
            <x-article :post="$post"/>
        @endforeach
    </div>
    {{$posts->links()}}
@else
    <p class="post-empty">{{__('forms.empty')}} <a href="{{localized_url('posts')}}">{{__('home.all-posts')}}</a></p>
@endif
