@props(['tags', 'selected' => []])
{{-- Existing tags are chosen, and any other text becomes a new tag when the article is saved: see public/assets/js/tags.js --}}
<div class="tag-field mb-3" id="tag-field" data-remove="{{__('ai.tag-remove')}}"
     data-selected="{{json_encode(array_map('intval', array_filter((array) old('tags', $selected), 'is_numeric')))}}"
     data-new="{{json_encode(array_values(array_filter((array) old('new_tags', []), 'is_array')))}}"
     data-tags="{{json_encode($tags->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name, 'name_en' => $tag->name_en, 'name_fr' => $tag->name_fr])->values())}}">
    <label for="tag-input" class="form-label">{{__('forms.tags')}}</label>
    <div class="tag-field__box form-control">
        <ul data-chips></ul>
        <input type="text" id="tag-input" list="tag-list" maxlength="50" autocomplete="off" aria-describedby="tag-help" enterkeyhint="done">
    </div>
    <datalist id="tag-list"></datalist>
    <small id="tag-help">{{__('ai.tag-help')}}</small>
    @foreach(['tags', 'tags.*', 'new_tags', 'new_tags.*.name'] as $key)
        @error($key)<span class="text-danger d-block">{{$message}}</span>@enderror
    @endforeach
</div>
<script src="{{asset('assets/js/tags.js')}}?v={{filemtime(public_path('assets/js/tags.js'))}}"></script>
