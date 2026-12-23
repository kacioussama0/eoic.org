@props(['title' => null])
@php
    $seo = seo()->resolve($title);
    $canonical = $seo->canonical();
    $codes = ['ar' => 'ar_AR', 'en' => 'en_US', 'fr' => 'fr_FR'];
    $locale = app()->getLocale();
@endphp
<title>{{$seo->fullTitle()}}</title>
<meta name="description" content="{{Str::limit($seo->description, 160, '…', preserveWords: true)}}">
<meta name="keywords" content="{{implode($locale === 'ar' ? '، ' : ', ', $seo->keywords)}}">
<meta name="author" content="{{\App\Models\Setting::current()?->display_name()}}">
<meta name="geo.region" content="CH-GE">
<meta name="geo.placename" content="{{__('seo.place')}}">
@foreach(array_filter(config('seo.verification')) as $name => $code)
<meta name="{{$name}}" content="{{$code}}">
@endforeach
@if($seo->indexable())
<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<link rel="canonical" href="{{$canonical}}">
@if(count($seo->alternates) > 1 && request()->integer('page') < 2)
@foreach($seo->alternates as $code => $path)
<link rel="alternate" hreflang="{{$code}}" href="{{canonical_url($path, $code)}}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{canonical_url(reset($seo->alternates), array_key_first($seo->alternates))}}">
@endif
@else
<meta name="robots" content="noindex, follow">
@endif
<meta property="og:site_name" content="{{\App\Models\Setting::current()?->display_name()}}">
<meta property="og:type" content="{{$seo->type}}">
<meta property="og:title" content="{{$seo->title}}">
<meta property="og:description" content="{{Str::limit($seo->description, 200, '…', preserveWords: true)}}">
<meta property="og:image" content="{{$seo->imageUrl()}}">
@if($seo->hasShareCard() || !$seo->image)
<meta property="og:image:type" content="{{$seo->hasShareCard() ? 'image/jpeg' : 'image/png'}}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@endif
<meta property="og:image:alt" content="{{$seo->title}}">
@if($canonical)
<meta property="og:url" content="{{$canonical}}">
@endif
<meta property="og:locale" content="{{$codes[$locale]}}">
@foreach(array_diff(array_keys($seo->alternates), [$locale]) as $code)
<meta property="og:locale:alternate" content="{{$codes[$code]}}">
@endforeach
@if($seo->published)
<meta property="article:published_time" content="{{$seo->published}}">
<meta property="article:modified_time" content="{{$seo->modified}}">
<meta property="article:author" content="https://www.facebook.com/MEDIA.EOIC/">
<meta property="article:publisher" content="https://www.facebook.com/MEDIA.EOIC/">
@if($seo->section)
<meta property="article:section" content="{{$seo->section}}">
@endif
@foreach($seo->tags as $tag)
<meta property="article:tag" content="{{$tag}}">
@endforeach
@endif
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@EOIC_Geneva">
<meta name="twitter:title" content="{{$seo->title}}">
<meta name="twitter:description" content="{{Str::limit($seo->description, 200, '…', preserveWords: true)}}">
<meta name="twitter:image" content="{{$seo->imageUrl()}}">
<meta name="twitter:image:alt" content="{{$seo->title}}">
<script type="application/ld+json">{!! json_encode($seo->jsonLd(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
