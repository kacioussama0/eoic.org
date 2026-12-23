@extends('admin.layouts.app')
@section('title',__('forms.add-articles'))



@section('content')


    <div class="card">
        <div class="card-body">

            <x-admin.assistant/>

                <form action="{{route('posts.store')}}" method="POST" enctype="multipart/form-data" class="mt-3">


                        @csrf

                    <h2 class="form-language" lang="ar">العربية</h2>


                    <x-admin.forms.input name="title" :title="__('forms.title')" type="text" :value="old('title')"/>

                        <div class="form-group">
                            <label for="category" class="form-label">{{__('home.categories')}}</label>
                            <select name="category" id="category" class="form-select">
                                @foreach($categories as $category)
                                    <option value="{{$category->id}}" @selected(old('category') == $category->id)>{{$category->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <x-admin.tags :tags="$tags"/>

                        <x-admin.forms.input name="image" :title="__('forms.picture')" type="file" :value="old('image')"/>
                        <x-admin.forms.text-area name="content" id="#content" class="content" :title="__('forms.article-content-ar')"  :value="old('content')"/>
                         <hr>
                        <h2 class="form-language" lang="en">English</h2>

                    <x-admin.forms.input name="title_en" :title="__('forms.title-in-en')" type="text" :value="old('title_en')"/>
                    <x-admin.slug locale="en" :value="old('slug_en')"/>
                        <x-admin.forms.input name="image_en" :title="__('forms.picture')" type="file" :value="old('image_en')"/>
                        <x-admin.forms.text-area name="content_en" id="content_1" :title="__('forms.article-content-en')"  :value="old('content_en')"/>
                        <hr>

                    <h2 class="form-language" lang="fr">Français</h2>

                    <x-admin.forms.input name="title_fr" :title="__('forms.title-in-fr')" type="text" :value="old('title_fr')"/>
                    <x-admin.slug locale="fr" :value="old('slug_fr')"/>
                        <x-admin.forms.input name="image_fr" :title="__('forms.picture')" type="file" :value="old('image_fr')"/>
                        <x-admin.forms.text-area name="content_fr" id="content_2" :title="__('forms.article-content-fr')"  :value="old('content_fr')"/>


                    <div class="mb-3">
                        <input type="datetime-local" class="form-control" name="created_at" value="{{date('Y-m-d H:i')}}">
                    </div>

                        <div class="form-check form-switch mb-3">
                            <label for="is_published">{{__('forms.share')}}</label>
                            <input class="form-check-input" type="checkbox" name="is_published" id="is_published" value="on">
                        </div>

                    <button type="submit" class="btn btn-primary w-100">{{__('forms.add-articles')}}</button>
                </form>

        </div>
    </div>


    <x-admin.editors :fields="['content' => 'ar', 'content_en' => 'en', 'content_fr' => 'fr']"/>
    <script src="{{asset('assets/js/assistant.js')}}?v={{filemtime(public_path('assets/js/assistant.js'))}}"></script>
@endsection
