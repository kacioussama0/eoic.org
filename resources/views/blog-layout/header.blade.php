@php
    $articles = \App\Models\Category::allOnce()->firstWhere('name', 'مقالات');

    // One list feeds both the desktop menu and the mobile menu.
    $menus = [
        'about' => [__('home.organization'), [
            [__('home.who-we-are'), localized_url('who-we-are')],
            [__('home.organisation-members'), localized_url('who-we-are') . '#organisation-members'],
            [__('home.beneficiaries'), localized_url('who-we-are') . '#beneficiaries'],
            [__('home.countries-deal'), localized_url('who-we-are') . '#countries'],
        ]],
        'news' => [__('home.news-and-activities'), $navCategories
            ->filter(fn ($category) => filled($category->name()))
            ->map(fn ($category) => [$category->name(), $category->url()])
            ->prepend([__('home.all-posts'), localized_url('posts')])->all()],
        'join' => [__('home.get-closure'), [
            [__('home.join-us'), localized_url('join-us'), 'ph:handshake-light'],
            [__('home.volunteer'), localized_url('volunteer'), 'ph:hand-heart-light'],
            [__('home.contact-us'), localized_url('contact'), 'ph:chat-text-light'],
        ]],
        'media' => [__('home.media'), [
            [__('home.videos'), localized_url('videos'), 'ph:video-camera-light'],
            [__('home.magazines'), localized_url('books'), 'ph:book-open-text-light'],
            ...($articles ? [[__('home.posts'), $articles->url(), 'ph:newspaper-light']] : []),
        ]],
    ];
    $languages = ['ar' => 'العربية', 'en' => 'English', 'fr' => 'Français'];
    $locale = app()->getLocale();
@endphp

<div class="top-bar">
    <div class="container-lg">
        <p>{{__('home.united-nations')}}</p>
        <div class="top-bar__contact">
            @if($settings->phone)
                <a href="tel:{{preg_replace('/[^0-9+]/', '', $settings->phone)}}"><iconify-icon icon="ph:phone-light"></iconify-icon> <bdi dir="ltr">{{$settings->phone}}</bdi></a>
            @endif
            @if($settings->email)
                <a href="mailto:{{$settings->email}}"><iconify-icon icon="ph:envelope-simple-light"></iconify-icon> <bdi dir="ltr">{{$settings->email}}</bdi></a>
            @endif
            @include('blog-layout.social')
        </div>
    </div>
</div>

<header class="site-header">
    <nav class="navbar p-0" aria-label="{{__('home.menu')}}">
        <div class="container-lg">

            <a href="{{localized_url()}}" class="site-brand">
                <img src="{{asset('assets/imgs/logo.svg')}}" alt="" width="56" height="58">
                <span>{{$settings->display_name()}}</span>
            </a>

            <ul class="site-nav">
                <li><a class="site-nav__link" href="{{localized_url()}}" @if(is_home()) aria-current="page" @endif>{{__('home.home')}}</a></li>
                @foreach($menus as $key => [$label, $links])
                    @continue(empty($links))
                    <li class="dropdown">
                        <button class="site-nav__link" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            {{$label}} <iconify-icon icon="ph:caret-down"></iconify-icon>
                        </button>
                        <ul class="dropdown-menu site-menu @if(count($links) > 6) site-menu--wide @endif">
                            @foreach($links as $link)
                                <li><a class="dropdown-item" href="{{$link[1]}}">@isset($link[2])<iconify-icon icon="{{$link[2]}}"></iconify-icon>@endisset {{$link[0]}}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>

            <div class="site-actions">
                <button class="icon-button" type="button" data-bs-toggle="modal" data-bs-target="#search" aria-label="{{__('home.search')}}">
                    <iconify-icon icon="ph:magnifying-glass"></iconify-icon>
                </button>

                <button class="icon-button" type="button" data-access-open aria-haspopup="dialog" aria-label="{{__('access.title')}}">
                    <iconify-icon icon="ph:person-arms-spread"></iconify-icon>
                </button>

                <div class="dropdown d-none d-xl-block">
                    <button class="icon-button icon-button--text" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{__('home.language')}}: {{$languages[$locale] ?? $locale}}">
                        <iconify-icon icon="ph:globe"></iconify-icon> <span lang="{{$locale}}">{{$languages[$locale] ?? $locale}}</span> <iconify-icon icon="ph:caret-down" class="language-caret"></iconify-icon>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end site-menu language-menu">
                        @foreach($languages as $code => $name)
                            <li><a class="dropdown-item" lang="{{$code}}" href="{{seo()->inLocale($code)}}" hreflang="{{$code}}" dir="{{$code == 'ar' ? 'rtl' : 'ltr'}}" @if($code == $locale) aria-current="true" @endif><span>{{$name}}</span>@if($code == $locale)<iconify-icon icon="ph:check-bold"></iconify-icon>@endif</a></li>
                        @endforeach
                    </ul>
                </div>

                @auth
                    <div class="dropdown d-none d-xl-block">
                        <button class="icon-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{__('forms.admin-panel')}}">
                            <iconify-icon icon="ph:user-fill"></iconify-icon>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end site-menu">
                            <li><a class="dropdown-item" href="{{url('admin')}}">{{__('forms.admin-panel')}}</a></li>
                            <li>
                                <form action="{{route('logout')}}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item">{{__('forms.log-out')}}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth

                <a href="{{localized_url('donate')}}" class="donate-button d-none d-sm-inline-flex">{{__('home.donate')}}</a>

                <button class="icon-button d-xl-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sideBar" aria-controls="sideBar" aria-label="{{__('home.menu')}}">
                    <iconify-icon icon="ph:list"></iconify-icon>
                </button>
            </div>
        </div>
    </nav>
</header>

<!-- Mobile menu -->
<div class="offcanvas offcanvas-end mobile-menu" tabindex="-1" id="sideBar" aria-label="{{__('home.menu')}}">
    <div class="offcanvas-header">
        <a href="{{localized_url()}}" class="site-brand">
            <img src="{{asset('assets/imgs/logo.svg')}}" alt="" width="48" height="50">
            <span>{{$settings->display_name()}}</span>
        </a>
        <button type="button" class="icon-button" data-bs-dismiss="offcanvas" aria-label="{{__('home.close')}}"><iconify-icon icon="ph:x"></iconify-icon></button>
    </div>

    <div class="offcanvas-body">
        <a class="mobile-menu__link" href="{{localized_url()}}" @if(is_home()) aria-current="page" @endif>{{__('home.home')}}</a>

        @foreach($menus as $key => [$label, $links])
            @continue(empty($links))
            <button class="mobile-menu__link collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mobile-{{$key}}" aria-expanded="false" aria-controls="mobile-{{$key}}">
                {{$label}} <iconify-icon icon="ph:caret-down"></iconify-icon>
            </button>
            <div class="collapse" id="mobile-{{$key}}">
                <ul class="mobile-menu__list">
                    @foreach($links as $link)
                        <li><a href="{{$link[1]}}">{{$link[0]}}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        @auth
            <a class="mobile-menu__link" href="{{url('admin')}}">{{__('forms.admin-panel')}}</a>
            <form action="{{route('logout')}}" method="POST">
                @csrf
                <button type="submit" class="mobile-menu__link">{{__('forms.log-out')}}</button>
            </form>
        @endauth

        <a href="{{localized_url('donate')}}" class="donate-button w-100 mt-4">{{__('home.donate')}}</a>

        <div class="mobile-menu__languages" role="group" aria-label="{{__('home.language')}}">
            @foreach($languages as $code => $name)
                <a lang="{{$code}}" href="{{seo()->inLocale($code)}}" @if($code == $locale) aria-current="true" @endif>{{$name}}</a>
            @endforeach
        </div>

        <img src="{{asset('assets/imgs/lines.svg')}}" alt="" class="w-100 my-3">
        @include('blog-layout.social')
    </div>
</div>
