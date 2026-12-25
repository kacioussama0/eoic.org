{{-- The article form, for adding ($post is null) and editing. Only the content fields get the text editor. --}}
@php
    $post ??= null;
    // An unticked box sends nothing, so after an error the box follows what was sent, not what is stored.
    $published = session()->hasOldInput() ? old('is_published') : $post?->is_published;
@endphp

<x-admin.assistant/>

<div class="post-form">
    <form action="{{$post ? route('posts.update',$post) : route('posts.store')}}" method="POST" enctype="multipart/form-data">
        @csrf
        @if($post)
            @method('PUT')
        @endif

        <section class="form-section" aria-labelledby="section-ar">
            <h2 class="form-language" id="section-ar" lang="ar">العربية</h2>
            <x-admin.forms.input name="title" :title="__('forms.title-in-ar')" type="text" :value="old('title',$post?->title)"/>
            <x-admin.photo name="image" :title="__('forms.picture-in-ar')" :current="$post?->image"/>
            <x-admin.forms.text-area name="content" :title="__('forms.article-content-ar')" :value="old('content',$post?->content)"/>
        </section>

        @foreach(['en' => 'English', 'fr' => 'Français'] as $locale => $language)
            <section class="form-section" aria-labelledby="section-{{$locale}}">
                <h2 class="form-language" id="section-{{$locale}}" lang="{{$locale}}">{{$language}}</h2>
                <x-admin.forms.input :name="'title_' . $locale" :title="__('forms.title-in-' . $locale)" type="text" :value="old('title_' . $locale,$post?->{'title_' . $locale})"/>
                <x-admin.slug :locale="$locale" :value="old('slug_' . $locale,$post?->{'slug_' . $locale})"/>
                <x-admin.photo :name="'image_' . $locale" :title="__('forms.picture-in-' . $locale)" :current="$post?->{'image_' . $locale} ?: $post?->image"/>
                <x-admin.forms.text-area :name="'content_' . $locale" :title="__('forms.article-content-' . $locale)" :value="old('content_' . $locale,$post?->{'content_' . $locale})"/>
            </section>
        @endforeach

        <section class="form-section" aria-labelledby="section-details">
            <h2 class="form-language" id="section-details">{{__('admin.article-details')}}</h2>
            <div class="form-group">
                <label for="category" class="form-label">{{__('forms.category')}}</label>
                <select name="category" id="category" class="form-select @error('category') is-invalid @enderror">
                    @foreach($categories as $category)
                        <option value="{{$category->id}}" @selected(old('category',$post?->category_id) == $category->id)>{{$category->name}}</option>
                    @endforeach
                </select>
                @error('category')
                <span class="text-danger">{{$message}}</span>
                @enderror
            </div>
            <x-admin.tags :tags="$tags" :selected="$post?->tags->modelKeys() ?? []"/>
            <x-admin.forms.input name="created_at" :title="__('admin.date')" type="datetime-local" :value="old('created_at',($post?->created_at ?? now())->format('Y-m-d\TH:i'))"/>
            <div class="form-group form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" name="is_published" id="is_published" value="on" @checked($published)>
                <label for="is_published" class="form-label">{{__('forms.share')}}</label>
            </div>
        </section>

        <button type="submit" class="btn btn-primary w-100">{{$post ? __('forms.edit') : __('forms.add-articles')}}</button>
    </form>
</div>

<x-admin.editors :fields="['content' => 'ar', 'content_en' => 'en', 'content_fr' => 'fr']"/>
<script src="{{asset('assets/js/assistant.js')}}?v={{filemtime(public_path('assets/js/assistant.js'))}}"></script>
