@php
$navCategories = \App\Models\Category::allOnce()->take(12);
$settings = \App\Models\Setting::current();
@endphp
<!-- Made By SKTE :) -->
<!-- Zakaria Seggar Front End -->
<!-- Kaci Oussama Back End -->

<!DOCTYPE html>
<html lang="{{app()->getLocale()}}" dir="{{app()->getLocale() == 'ar' ? 'rtl' : 'ltr'}}">
<head>
    <!-- Start Meta -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo :title="trim(html_entity_decode($__env->yieldContent('title'), ENT_QUOTES))"/>
    <!-- End Meta -->
    <script>
        // Photos that no longer exist: cards fall back to the logo, articles skip them.
        document.addEventListener('error', event => {
            const image = event.target;
            if (image.tagName !== 'IMG' || image.dataset.failed) return;
            image.dataset.failed = true;
            if (image.closest('.article-body')) return image.remove();
            const frame = image.closest('.post-card__media, .hero-slide__media, .book__cover');
            if (!frame) return;
            frame.classList.add(`${frame.classList[0]}--empty`, 'pattern-bg');
            image.removeAttribute('srcset');
            image.src = '{{asset('assets/imgs/logo-white.svg')}}';
        }, true);
    </script>
    <script>
        // Reading preferences, before the page is drawn. Chosen in the access component, used by access.js and layout.css.
        try {
            const { size, ...wishes } = JSON.parse(localStorage.getItem('access')) ?? {};
            if (size > 1) document.documentElement.style.setProperty('--text-zoom', size);
            Object.keys(wishes).forEach(name => wishes[name] === true && document.documentElement.classList.add(`access-${name}`));
        } catch {}
    </script>
    <!-- Start Links -->
    <link rel="icon href="{{asset('favicon.ico')}}" sizes="48x48">
    <link rel="icon" href="{{asset('assets/imgs/logo.svg')}}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{asset('assets/imgs/apple-touch-icon.png')}}">

    @if(app()->getLocale() == 'ar')
    <link rel="stylesheet" href="{{asset('assets/css/bootstrap.rtl.css')}}">
    @else
    <link rel="stylesheet" href="{{asset('assets/css/bootstrap.css')}}">
    @endif
    <script src="https://code.jquery.com/jquery-3.6.1.min.js" ></script>
    <link rel="stylesheet" href="{{asset('assets/css/icons.css')}}">
    <script src="{{asset('assets/iconify/icons.js')}}"></script>
    <script src="{{asset('assets/iconify/iconify-icon.min.js')}}"></script>
    <link rel="preload" href="{{asset('assets/fonts/itfOmniaNaskh-Bold.otf')}}" as="font" type="font/otf" crossorigin>
    <link rel="stylesheet" href="{{asset('assets/css/fonts.css')}}">
    <link type="text/css" rel="stylesheet" href="{{asset('assets/css/blog.css')}}" />
    <link type="text/css" rel="stylesheet" href="{{asset('assets/css/blog_style.css')}}" />
    <link type="text/css" rel="stylesheet" href="{{asset('assets/css/layout.css')}}?v={{filemtime(public_path('assets/css/layout.css'))}}" />
    <link type="text/css" rel="stylesheet" href="{{asset('assets/css/animate.css')}}" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@6.6.6/css/flag-icons.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    @livewireStyles

    <script async charset="utf-8" src="https://cdn.embedly.com/widgets/platform.js"></script>
    <!-- End Links -->

    <style class="embedly-css">
        .card , div.brd  {
            border-radius: 15px;
            overflow: hidden;
        }
        .card .hdr , .card .brd a{
            display:none;
        }
    </style>


    @yield('styles')

    <script>
        // Marks photos too tall to be cropped to a card, as they load.
        document.addEventListener('load', ({ target }) => target.matches?.('.post-card__media img') && target.classList.toggle('is-tall', target.naturalWidth < target.naturalHeight * 1.15), true);
    </script>
</head>

<body class="overflow-hidden">
<a class="skip-link" href="#content">{{__('access.skip')}}</a>
<x-loader/>


<!-- Start Search Modal -->

<div class="modal fade search-modal" id="search" tabindex="-1" data-api="{{route('api.search', app()->getLocale(), false)}}" data-text="{{json_encode(['searching' => __('home.searching'), 'none' => __('home.no-results'), 'all' => __('home.all-results'), 'error' => __('home.search-error'), 'found' => __('access.found')])}}" aria-label="{{__('home.search')}}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{localized_url('search')}}" method="GET" role="search" class="search-modal__form">
                <iconify-icon icon="ph:magnifying-glass"></iconify-icon>
                <input name="result" type="search" required autocomplete="off" enterkeyhint="search" value="{{request()->routeIs('search') ? request('result') : ''}}" placeholder="{{__('home.search-placeholder')}}" aria-label="{{__('home.search-placeholder')}}">
                <button class="donate-button" type="submit">{{__('home.search')}}</button>
                <button class="icon-button" type="button" data-bs-dismiss="modal" aria-label="{{__('home.close')}}"><iconify-icon icon="ph:x"></iconify-icon></button>
            </form>

            <p class="search-modal__status" role="status"></p>
            <div class="search-modal__results"></div>

            <div class="search-modal__topics">
                <h2>{{__('home.browse-topics')}}</h2>
                <ul>
                    @foreach($navCategories->filter(fn ($category) => filled($category->name())) as $category)
                        <li><a href="{{$category->url()}}">{{$category->name()}}</a></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- End Search Modal -->



@include('blog-layout.header')


<!-- Start Content -->

<main id="content" tabindex="-1">
@yield('content')
</main>

<!-- End Content -->

@include('blog-layout.footer')
<x-access/>

<!-- Start Scripts -->



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{asset('assets/js/wow.min.js')}}"></script>
<script>
    new WOW().init();
</script>
@livewireScripts
<script async charset="utf-8" src="//cdn.embedly.com/widgets/platform.js"></script>

<script>
    document.querySelectorAll( 'oembed[url]' ).forEach( element => {
        // Create the <a href="..." class="embedly-card"></a> element that Embedly uses
        // to discover the media.
        const anchor = document.createElement( 'a' );

        anchor.setAttribute( 'href', element.getAttribute( 'url' ) );
        anchor.className = 'embedly-card';

        element.appendChild( anchor );
    } );
</script>

<script>
    document.getElementById('search').addEventListener('shown.bs.modal', event => event.target.querySelector('input').select());

    // Load the YouTube player only when a visitor asks for the video.
    document.addEventListener('click', event => {
        const video = event.target.closest('[data-youtube]');
        if (!video || event.metaKey || event.ctrlKey || !video.querySelector('.video__play')) return;
        event.preventDefault();
        const player = document.createElement('iframe');
        player.src = `https://www.youtube-nocookie.com/embed/${video.dataset.youtube}?autoplay=1&rel=0`;
        player.title = video.querySelector('.video__title').textContent;
        player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
        player.allowFullscreen = true;
        player.referrerPolicy = 'strict-origin-when-cross-origin';
        video.querySelector('.video__frame').replaceChildren(player);
        player.focus();
    });

    document.addEventListener('click', async event => {
        const button = event.target.closest('[data-copy-link]');
        if (!button) return;
        await navigator.clipboard.writeText(button.dataset.copyLink);
        const label = button.querySelector('span'), text = label.textContent;
        label.textContent = button.dataset.copied;
        announce(button.dataset.copied);
        setTimeout(() => label.textContent = text, 2000);
    });
</script>

<script src="{{asset('assets/js/access.js')}}?v={{filemtime(public_path('assets/js/access.js'))}}"></script>
<script src="{{asset('assets/js/search.js')}}?v={{filemtime(public_path('assets/js/search.js'))}}"></script>
@yield('side-scripts')
@yield('scripts')


<!-- End Scripts -->
</body>

</html>
