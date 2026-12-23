{{-- Without fields it works on the article form (public/assets/js/assistant.js). For other forms, give the names of the
     Arabic fields; their translations go to the fields ending in _en and _fr (public/assets/js/assistant-fields.js). --}}
@props(['fields' => null, 'translate' => true])
<section class="assistant" id="assistant" aria-labelledby="assistant-title"
         data-translate="{{route($fields ? 'assistant.translate' : 'posts.translate')}}" data-suggest="{{route($fields ? 'assistant.suggest' : 'posts.suggest')}}"
         data-fields="{{json_encode($fields ?? [])}}"
         data-texts="{{json_encode(collect(__('ai'))->merge(['failed' => __('ai.errors.failed'), 'network' => __('ai.errors.network'), 'busy' => __('ai.errors.busy')])->except('errors'))}}">
    <h2 id="assistant-title"><iconify-icon icon="ph:sparkle"></iconify-icon> {{__('ai.title')}}</h2>
    <p>{{__($fields ? 'ai.intro-fields' : 'ai.intro')}}</p>
    <div class="assistant__actions">
        @if($translate)
            <button type="button" class="btn btn-primary" data-do="translate"><iconify-icon icon="ph:translate"></iconify-icon> {{__('ai.translate')}}</button>
        @endif
        <button type="button" class="btn btn-outline-primary" data-do="suggest"><iconify-icon icon="ph:lightbulb"></iconify-icon> {{__('ai.suggest')}}</button>
    </div>
    <div class="assistant__status" role="status" data-status></div>
    <div data-reviews></div>
    <div class="assistant__results" data-results hidden></div>
</section>
<script src="{{asset('assets/js/assistant-tools.js')}}?v={{filemtime(public_path('assets/js/assistant-tools.js'))}}"></script>
@if($fields)
    <script src="{{asset('assets/js/assistant-fields.js')}}?v={{filemtime(public_path('assets/js/assistant-fields.js'))}}" defer></script>
@endif
