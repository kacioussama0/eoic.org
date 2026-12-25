@php
    $settings = \App\Models\Setting::current();
    $rtl = app()->getLocale() == 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{app()->getLocale()}}" dir="{{$rtl ? 'rtl' : 'ltr'}}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2e3192">
    <meta name="csrf-token" content="{{csrf_token()}}">
    <title>@yield('title') | {{$settings?->display_name()}}</title>

    <link rel="icon" href="{{asset('assets/imgs/logo.svg')}}" type="image/svg+xml">
    <link rel="preload" href="{{asset('assets/fonts/itfOmniaNaskh-Bold.otf')}}" as="font" type="font/otf" crossorigin>
    <link rel="stylesheet" href="{{asset('assets/css/' . ($rtl ? 'bootstrap.rtl.css' : 'bootstrap.css'))}}">
    <link rel="stylesheet" href="{{asset('assets/css/fonts.css')}}">
    <link rel="stylesheet" href="{{asset('assets/css/icons.css')}}">
    <link rel="stylesheet" href="{{asset('assets/css/admin.css')}}?v={{filemtime(public_path('assets/css/admin.css'))}}">
    <script src="{{asset('assets/iconify/icons.js')}}"></script>
    <script src="{{asset('assets/iconify/iconify-icon.min.js')}}"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>

    @livewireStyles
    <script>
        // A photo whose file is missing shows the logo.
        document.addEventListener('error', event => {
            const image = event.target;
            if (image.tagName !== 'IMG' || image.dataset.failed) return;
            image.dataset.failed = true;
            image.removeAttribute('srcset');
            image.style.objectFit = 'contain';
            image.src = '{{asset('assets/imgs/logo.svg')}}';
        }, true);
    </script>
</head>
<body class="overflow-hidden">
<a class="skip-link" href="#admin-main">{{__('access.skip')}}</a>

<x-loader/>

<div class="admin">
    @include('admin.layouts.side')

    <div class="admin-main">
        <header class="admin-header">
            <button type="button" class="action d-xl-none" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="{{__('admin.menu')}}"><iconify-icon icon="ph:list"></iconify-icon></button>
            <h1>@yield('title')</h1>
            <a href="{{localized_url()}}" class="btn btn-link" target="_blank"><iconify-icon icon="ph:globe"></iconify-icon> <span class="d-none d-md-inline">{{__('admin.view')}}</span></a>
            <form action="{{route('logout')}}" method="POST">
                @csrf
                <button class="btn btn-link"><iconify-icon icon="ph:sign-out"></iconify-icon> <span class="d-none d-md-inline">{{__('forms.log-out')}}</span></button>
            </form>
        </header>

        {{-- Not "content": that is the id of the article's text field. --}}
        <main class="admin-content" id="admin-main" tabindex="-1">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{session('success')}}</div>
            @endif
            @if(session('failed'))
                <div class="alert alert-danger" role="alert">{{session('failed')}}</div>
            @endif

            @yield('content')
        </main>

@include('admin.layouts.footer')
