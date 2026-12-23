@php

    // The latest articles and dialogues are only displayed on the homepage.
    if(is_home()) {
        $latestIn = fn ($category) => $category ? \App\Models\Post::where('category_id', $category->id)
            ->where('is_published', 'on')->readableIn()->latest()->take(3)->get() : collect();

        $articlesCategory = $categories->firstWhere('name', 'مقالات');
        $dialoguesCategory = $categories->firstWhere('name', 'حوارات');
        $Articles = $latestIn($articlesCategory);
        $Dialogues = $latestIn($dialoguesCategory);
    }

  $project = \App\Models\Project::latest()->first();



@endphp

<div class="col-lg-4 d-lg-block d-md-none order-0 order-lg-1">


@if(!empty($project))
    <section class="panel d-lg-block d-none">
        <div class="panel__head"><h3>{{__('home.our-projects')}}</h3></div>
        <h4 class="panel__title">{{$project->title()}}</h4>
        <p class="panel__text">{{Str::limit(Str::squish(html_entity_decode(strip_tags((string) $project->description()))), 120)}}</p>
        <div class="panel__foot">
            <strong>{{$project->amount}} €</strong>
            <a href="{{localized_url('donate')}}" class="donate-button">{{__('home.donate')}}</a>
        </div>
    </section>
@endif


@if(is_home())
    @php
        $prayerText = [
            'geneva' => __('home.geneva'),
            'mine' => __('home.my-location'),
            'in' => __('home.prayer-in'),
            'error' => __('home.prayer-error'),
            'notFound' => __('home.place-not-found'),
            'noPosition' => __('home.no-position'),
        ];
    @endphp
    <section class="prayers" id="prayers" aria-labelledby="prayers-title" data-locale="{{app()->getLocale()}}" data-text="{{json_encode($prayerText)}}">
        <header class="prayers__header">
            <div class="prayers__title">
                <h3 id="prayers-title">{{__('home.prayer-times')}}</h3>
                <button type="button" class="prayers__place" data-bs-toggle="collapse" data-bs-target="#prayers-place" aria-expanded="false" aria-controls="prayers-place">
                    <iconify-icon icon="ph:map-pin-light"></iconify-icon>
                    <span class="visually-hidden">{{__('home.change-place')}}:</span>
                    <span data-place>{{__('home.geneva')}}</span>
                    <iconify-icon icon="ph:caret-down"></iconify-icon>
                </button>
            </div>
            <div class="collapse" id="prayers-place">
                <form class="prayers__form">
                    <label for="prayers-country">{{__('home.country')}}</label>
                    <select id="prayers-country" name="country" class="form-select"></select>
                    <label for="prayers-city">{{__('home.city-optional')}}</label>
                    <input id="prayers-city" name="city" class="form-control" autocomplete="address-level2">
                    <button type="submit" class="donate-button">{{__('home.show-times')}}</button>
                    <button type="button" class="prayers__locate" data-locate><iconify-icon icon="ph:crosshair-simple"></iconify-icon> {{__('home.use-my-location')}}</button>
                </form>
            </div>
            <div class="prayers__next" data-next hidden>
                <span>{{__('home.next-prayer')}}</span>
                <strong data-next-name></strong>
                <span data-next-countdown></span>
            </div>
            <p class="prayers__date"><span data-gregorian></span><span data-hijri></span></p>
        </header>

        <p class="prayers__error" data-error role="alert" hidden></p>
        <ul>
            @foreach(['Fajr' => 'moon-light', 'Sunrise' => 'sun-horizon-light', 'Dhuhr' => 'sun-light', 'Asr' => 'cloud-sun-light', 'Maghrib' => 'sun-dim-light', 'Isha' => 'moon-stars-light'] as $prayer => $icon)
                <li data-prayer="{{$prayer}}">
                    <iconify-icon icon="ph:{{$icon}}"></iconify-icon>
                    <span>{{__('home.' . strtolower($prayer))}}</span>
                    <time>--:--</time>
                </li>
            @endforeach
        </ul>
    </section>

@endif

    @if(is_home() )

        @if(count($Articles))
            <x-side-posts :title="__('home.posts')" :url="$articlesCategory->url()" :posts="$Articles"/>
        @endif

        @if(count($Dialogues))
            <x-side-posts :title="__('forms.dialogues')" :url="$dialoguesCategory->url()" :posts="$Dialogues"/>
        @endif

    @endif
</div>

@section('side-scripts')
@if(is_home())
    <script src="{{asset('assets/js/prayer-times.js')}}"></script>
@endif
@endsection
