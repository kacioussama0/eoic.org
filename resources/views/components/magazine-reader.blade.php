{{-- The modal that magazines open in, once per page. Used by public/assets/js/reader.js --}}
@once
<dialog class="reader" id="reader" aria-labelledby="reader-title" data-assets="{{asset('assets/pdfjs')}}/"
        data-page="{{__('seo.reader.page')}}" data-full="{{__('seo.reader.full')}}" data-exit="{{__('seo.reader.exit')}}"
        data-zoom-in="{{__('seo.reader.zoom')}}" data-zoom-out="{{__('seo.reader.unzoom')}}">
    <header class="reader__head">
        <h2 id="reader-title" data-heading></h2>
        <button type="button" class="reader__share" data-copy-link="" data-copied="{{__('home.link-copied')}}"><iconify-icon icon="ph:link-simple"></iconify-icon> <span>{{__('home.copy-link')}}</span></button>
        <button type="button" class="icon-button" data-close aria-label="{{__('home.close')}}"><iconify-icon icon="ph:x"></iconify-icon></button>
    </header>
    <div class="reader__area" data-area>
        <div class="reader__stage">
            <div class="reader__loading" data-loading role="status">
                <img data-cover alt="" hidden>
                <p>{{__('seo.reader.loading')}}… <span data-progress dir="ltr"></span></p>
                <div class="reader__bar" data-bar aria-hidden="true"></div>
            </div>
            <p class="reader__error" data-error role="alert" hidden>{{__('seo.reader.error')}}</p>
            <div class="reader__book" data-book></div>
        </div>
        <div class="reader__controls" data-controls hidden>
            <button type="button" class="icon-button" data-prev aria-label="{{__('seo.reader.prev')}}"><iconify-icon icon="ph:caret-left"></iconify-icon></button>
            <input type="range" min="1" value="1" data-slider aria-label="{{__('seo.reader.go')}}">
            <output data-position aria-live="polite"></output>
            <button type="button" class="icon-button" data-next aria-label="{{__('seo.reader.next')}}"><iconify-icon icon="ph:caret-right"></iconify-icon></button>
            <button type="button" class="icon-button" data-zoom aria-label="{{__('seo.reader.zoom')}}"><iconify-icon icon="ph:magnifying-glass-plus"></iconify-icon></button>
            <button type="button" class="icon-button" data-fullscreen aria-label="{{__('seo.reader.full')}}"><iconify-icon icon="ph:corners-out"></iconify-icon></button>
        </div>
    </div>
</dialog>
<script src="{{asset('assets/pageflip/page-flip.browser.js')}}" defer></script>
<script type="module" src="{{asset('assets/js/reader.js')}}?v={{filemtime(public_path('assets/js/reader.js'))}}"></script>
@endonce
