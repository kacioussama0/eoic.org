@extends('blog-layout.app')
@section('title',$post->title())
@section('content')

    @php
        $category = $post->category?->name() ? $post->category : null;
        $image = $post->imagePath();
        $crumbs = [[__('home.all-posts'), localized_url('posts')], ...($category ? [[$category->name(), $category->url()]] : [])];
        $tagsHere = $post->tags->filter(fn ($tag) => filled($tag->name()));
    @endphp

    <article data-photos data-text="{{json_encode(['enlarge' => __('home.enlarge'), 'photos' => __('home.photos'), 'close' => __('home.close'), 'next' => __('home.next'), 'previous' => __('home.previous')])}}">
        <x-page-header :title="$post->title()" :crumbs="$crumbs">
            <p class="page-banner__facts">
                <time datetime="{{$post->created_at->toDateString()}}">{{$post->created_at->translatedFormat('j F Y')}}</time>
                <span>{{trans_choice('home.read-time', $post->readingMinutes())}}</span>
            </p>
            @if($image)
                <x-slot:media>
                    <div class="page-banner__photo">
                        <img {{photo_attributes($image,'(min-width: 992px) 520px, 100vw')}} alt="{{$post->title()}}" fetchpriority="high">
                    </div>
                </x-slot:media>
            @endif
        </x-page-header>

        <div class="container-lg post-page">
            <div class="post-page__main">
                <button type="button" class="listen-button" data-listen="article" hidden><iconify-icon icon="ph:speaker-high"></iconify-icon> {{__('access.listen')}}</button>
                <div class="article-body">
                    {!! $post->html() !!}
                </div>

                @if(count($tagsHere))
                    <nav class="article-tags" aria-label="{{__('forms.tags')}}">
                        @foreach($tagsHere as $tag)
                            <a href="{{$tag->url()}}" rel="tag">#{{$tag->name()}}</a>
                        @endforeach
                    </nav>
                @endif

                <x-share :title="$post->title()" :url="$post->shortUrl()"/>

                @auth
                    <a href="{{route('posts.edit',$post)}}" class="btn btn-secondary"><iconify-icon icon="ph:pencil-simple-line-light" class="me-2"></iconify-icon>{{__('forms.edit-articles')}}</a>
                @endauth
            </div>

            <aside class="post-page__side">
                <x-side-posts :title="__('home.latest-posts')" :url="localized_url('posts')" :posts="$latest"/>
            </aside>
        </div>
    </article>

    <div class="container-lg">
        @if($prev || $next)
            <nav class="post-steps" aria-label="{{__('forms.previous-article')}} / {{__('forms.next-article')}}">
                @foreach(['prev' => $prev, 'next' => $next] as $step => $other)
                    @if($other)
                        <a href="{{$other->url()}}" rel="{{$step}}" class="post-steps__{{$step}}">
                            @if($other->imagePath())<img {{photo_attributes($other->imagePath(),'96px')}} alt="" loading="lazy">@endif
                            <span><small>{{__($step == 'prev' ? 'forms.previous-article' : 'forms.next-article')}}</small>{{$other->title()}}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        @endif

        @if(count($related))
            <section class="more-posts" aria-labelledby="more-posts">
                <x-section-head id="more-posts" :title="__('seo.related_posts')" :url="$category?->url()"/>
                <div class="post-grid">
                    @foreach($related as $relatedPost)
                        <x-article :post="$relatedPost"/>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <script src="{{asset('assets/js/photos.js')}}?v={{filemtime(public_path('assets/js/photos.js'))}}" defer></script>
@endsection
