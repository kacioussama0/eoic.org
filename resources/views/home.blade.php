@extends('blog-layout.app')
@section('title',__('home.home'))

@section('styles')
    <link rel="stylesheet" href="{{asset('assets/css/breaking-news-ticker.min.css')}}">

@endsection

@section('content')

    <h1 class="visually-hidden">{{$settings->display_name()}}: {{$settings->slogan()}}</h1>



    @if(count($news_titles))

    <div class="bn-breaking-news position-fixed bottom-0 end-0 w-100" id="newsTicker2" style="z-index: 999">
        <div class="bn-label">{{__('home.important-news')}}</div>
        <div class="bn-news">
            <ul>
                @foreach($news_titles as $title)

                    <li>
                        <span class="bn-seperator ms-3" style="background-image:url('{{asset('assets/imgs/zellig.svg')}}');"></span>

                        <span>{{$title->title()}}</span>

                    </li>

                @endforeach
            </ul>
        </div>

    </div>
@endif

@if(count($last_posts))

    <div class="container-lg px-0 px-lg-2">
            @php $slides = $slider_posts->filter(fn ($post) => filled($post->title()))->take(5)->values(); @endphp

            @if(count($slides))
            <section id="LastPosts" class="carousel slide hero-carousel" data-bs-ride="carousel" data-bs-interval="6000" data-bs-pause="false" aria-label="{{__('home.last-posts')}}">
                <div class="carousel-inner">
                    @foreach($slides as $post)
                        @php $image = $post->imagePath(); @endphp
                        <div class="carousel-item @if($loop->first) active @endif">
                            <div class="hero-slide">
                                <div class="hero-slide__media @if(!$image) hero-slide__media--empty pattern-bg @endif">
                                    <img @if($image) {{photo_attributes($image,'(min-width: 992px) 760px, 100vw')}} @else src="{{asset('assets/imgs/logo-white.svg')}}" @endif alt="{{$image ? $post->title() : ''}}" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                                </div>
                                <div class="hero-slide__text">
                                    @if($post->category)
                                        <a class="hero-slide__category" href="{{$post->category->url()}}">{{$post->category->name()}}</a>
                                    @endif
                                    <h2><a href="{{$post->url()}}">{{$post->title()}}</a></h2>
                                    <p>{{$post->excerpt(170)}}</p>
                                    <time datetime="{{$post->created_at->toDateString()}}">{{$post->created_at->translatedFormat('j F Y')}}</time>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if(count($slides) > 1)
                    <div class="hero-carousel__controls">
                        <button type="button" data-bs-target="#LastPosts" data-bs-slide="prev" aria-label="{{__('home.previous')}}"><iconify-icon icon="ph:caret-left"></iconify-icon></button>
                        <button type="button" data-bs-target="#LastPosts" data-bs-slide="next" aria-label="{{__('home.next')}}"><iconify-icon icon="ph:caret-right"></iconify-icon></button>
                        <div class="carousel-indicators">
                            @foreach($slides as $post)
                                <button type="button" data-bs-target="#LastPosts" data-bs-slide-to="{{$loop->index}}" @if($loop->first) class="active" aria-current="true" @endif aria-label="{{$post->title()}}"></button>
                            @endforeach
                        </div>
                        <button type="button" id="carousel-pause" aria-label="{{__('home.pause')}}" data-pause="{{__('home.pause')}}" data-play="{{__('home.play')}}"><iconify-icon icon="ph:pause-fill"></iconify-icon></button>
                    </div>
                @endif
            </section>
            @endif

    </div>

    <nav class="container-lg paths" aria-label="{{__('home.shortcuts')}}">
        @foreach([
            ['who-we-are', __('home.who-we-are'), 'info'],
            ['books', __('home.magazines'), 'book-open-text-light'],
            ['join-us', __('home.join-us'), 'handshake-light'],
            ['volunteer', __('home.volunteer'), 'hand-heart-light'],
            ['contact', __('home.contact-us'), 'chat-text-light'],
        ] as [$path, $name, $icon])
            <a href="{{localized_url($path)}}"><iconify-icon icon="ph:{{$icon}}"></iconify-icon> {{$name}}</a>
        @endforeach
    </nav>

    <div class="container-lg home-section">
        <div class="row">
            <section class="col-lg-8" aria-labelledby="latest-title">
                <x-section-head id="latest-title" :title="__('home.last-posts')"/>
                <div class="post-lead">
                    @foreach($last_posts as $post)
                        <x-article :post="$post" :layout="$loop->first ? 'row' : 'grid'"/>
                    @endforeach
                </div>
            </section>

            @include('blog-layout.side')
        </div>
    </div>

    @if(count($magazines))
        @php $latestIssue = $magazines->first(); @endphp
        <section class="shelf" aria-labelledby="magazines-title">
            <div class="container-lg shelf__grid">
                <div class="shelf__latest">
                    <x-magazine :magazine="$latestIssue"/>
                    <div>
                        <p>{{__('home.latest-issue')}}</p>
                        <h2 id="magazines-title">{{$latestIssue->title()}}</h2>
                        <a class="shelf__read" href="{{$latestIssue->url()}}" data-magazine="{{$latestIssue->bookUrl()}}" data-title="{{$latestIssue->title()}}" data-share="{{$latestIssue->shortUrl()}}"><iconify-icon icon="ph:book-open-text-light"></iconify-icon> {{__('home.read-issue')}}</a>
                        <a class="shelf__all" href="{{localized_url('books')}}">{{__('home.all-magazines')}}</a>
                    </div>
                </div>
                @if(count($magazines) > 1)
                    <div class="shelf__row">
                        @foreach($magazines->slice(1, 4) as $magazine)
                            <x-magazine :magazine="$magazine"/>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @php
        // One query for the latest 3 posts of every category.
        $categories->load(['posts' => fn ($query) => $query->with('category', 'tags')
            ->where('is_published', 'on')->readableIn()->latest()->limit(3)]);

        // The category with the newest post comes first.
        $categories = $categories
            ->filter(fn ($category) => filled($category->name()) && count($category->posts))
            ->sortByDesc(fn ($category) => $category->posts->first()->created_at)
            ->values();
    @endphp

    @foreach($categories as $category)
        {{-- Sections take turns: one lead story with two beside it, then three equal cards. --}}
        @php $lead = $loop->odd && count($category->posts) === 3; @endphp
        <section class="home-section container-lg" aria-labelledby="category-{{$category->id}}">
            <x-section-head :id="'category-' . $category->id" :title="$category->name()" :url="$category->url()"/>
            <div class="{{$lead ? 'post-feature' : 'post-trio'}}">
                @foreach($category->posts as $post)
                    <x-article :post="$post" :layout="$lead && !$loop->first ? 'compact' : 'grid'"/>
                @endforeach
            </div>
        </section>

        {{-- Videos sit between the busiest topics. --}}
        @if($loop->iteration === min(2, count($categories)) && count($videos))
            <section class="home-section home-section--tint" aria-labelledby="videos-title">
                <div class="container-lg">
                    <x-section-head id="videos-title" :title="__('home.videos')" :url="localized_url('videos')"/>
                    <div class="video-feature">
                        @foreach($videos as $video)
                            <x-video :video="$video"/>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    @endforeach

    @section('scripts')
        <script>
            (() => {
                const root = document.getElementById('LastPosts'), button = document.getElementById('carousel-pause');
                if (!root || !button) return;
                const carousel = bootstrap.Carousel.getOrCreateInstance(root);
                let paused = false;

                const setPaused = value => {
                    paused = value;
                    paused ? carousel.pause() : carousel.cycle();
                    root.classList.toggle('is-paused', paused);
                    button.setAttribute('aria-label', paused ? button.dataset.play : button.dataset.pause);
                    button.firstElementChild.setAttribute('icon', paused ? 'ph:play-fill' : 'ph:pause-fill');
                };

                button.addEventListener('click', () => setPaused(!paused));
                // Bootstrap restarts the timer after a manual change: keep it stopped while paused.
                root.addEventListener('slid.bs.carousel', () => paused && setTimeout(() => carousel.pause()));
                // Slides wait for people who are moving through them with a keyboard or screen reader.
                root.addEventListener('focusin', event => event.target !== button && event.target.matches(':focus-visible') && !paused && setPaused(true));
                addEventListener('access-still', () => setPaused(true));
                if (matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('access-still')) window.addEventListener('load', () => setPaused(true));
            })();
        </script>

        <script src="{{asset('assets/js/ideabox-news-ticker.min.js')}}"></script>

        <script>

            $(document).ready(function(){

                $('#newsTicker2').breakingNews({
                    effect: 'typography',
                    delayTimer: 5000,
                    fontSize: 14,
                    @if(app()->getLocale() == 'ar')
                    direction: 'rtl',
                    @endif
                });

            });

        </script>









    @endsection

@else

    <div class="container-lg py-5">
        <p class="text-center fs-4 my-5">{{__('forms.empty')}}</p>
    </div>

@endif

@endsection
