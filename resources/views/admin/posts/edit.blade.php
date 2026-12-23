@extends('admin.layouts.app')
@section('title',__('forms.edit-articles'))



@section('content')


    <div class="card">
        <div class="card-body">

            <x-admin.assistant/>

            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="arabic-tab" data-bs-toggle="tab" data-bs-target="#home-tab-pane" type="button" role="tab" aria-controls="home-tab-pane" aria-selected="true"><span lang="ar">العربية</span></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="english-tab" data-bs-toggle="tab" data-bs-target="#profile-tab-pane" type="button" role="tab" aria-controls="profile-tab-pane" aria-selected="false"><span lang="en">English</span></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="frensh-tab" data-bs-toggle="tab" data-bs-target="#contact-tab-pane" type="button" role="tab" aria-controls="contact-tab-pane" aria-selected="false"><span lang="fr">Français</span></button>
                </li>
                <li class="nav-item" role="presentation">
                </li>
            </ul>
            <form action="{{route('posts.update',$post)}}" method="POST" enctype="multipart/form-data" class="mt-3">
                @csrf
                @method('PUT')
                <div class="tab-content" id="myTabContent">

                    <div class="tab-pane fade show active" id="home-tab-pane" role="tabpanel" aria-labelledby="home-tab" tabindex="0">


                        <x-admin.forms.input :value="old('title',$post->title)" name="title" :title="__('forms.title')" type="text" />

                        <div class="form-group">
                            <label for="category" class="form-label">{{__('forms.category')}}</label>
                            <select name="category" id="category" class="form-select">
                                @foreach($categories as $category)
                                    <option value="{{$category->id}}" @if(old('category',$post->category_id) == $category->id) selected @endif>{{$category->name}}</option>
                                @endforeach
                            </select>
                        </div>

                        <x-admin.tags :tags="$tags" :selected="$post->tags->modelKeys()"/>

                        <x-admin.forms.input name="image" :title="__('forms.picture')" type="file" :value="$post -> image"/>

                        <img {{photo_attributes($post->image,'250px')}} alt="" class="rounded" style="width: 250px">

                        <x-admin.forms.text-area :value="old('content',$post->content)" name="content" id="#content" class="content" :title="__('forms.article-content')"  />

                        <input type="datetime-local" class="form-control" name="created_at" value="{{$post -> created_at}}">


                        <div class="form-check form-switch mb-3">
                            <label for="is_published">{{__('forms.share')}}</label>
                            <input class="form-check-input" type="checkbox" name="is_published" id="is_published" value="on" @if($post -> is_published) checked @endif>
                        </div>


                    </div>



                    <div class="tab-pane fade" id="profile-tab-pane" role="tabpanel" aria-labelledby="profile-tab" tabindex="0">
                        <x-admin.forms.input :value="old('title_en',$post->title_en)" name="title_en" :title="__('forms.title-in-en')" type="text" />
                        <x-admin.slug locale="en" :value="old('slug_en',$post->slug_en)"/>
                        <x-admin.forms.input name="image_en" :title="__('forms.picture')" type="file" :value="old('image_en')"/>
                        <img {{photo_attributes($post->image_en ?: $post->image,'250px')}} alt="" class="rounded" style="width: 250px">

                        <x-admin.forms.text-area :value="old('content_en',$post->content_en)" name="content_en" id="content_1" :title="__('forms.article-content')"  />

                    </div>
                    <div class="tab-pane fade" id="contact-tab-pane" role="tabpanel" aria-labelledby="contact-tab" tabindex="0">
                        <x-admin.forms.input :value="old('title_fr',$post->title_fr)" name="title_fr" :title="__('forms.title-in-fr')" type="text" />
                        <x-admin.slug locale="fr" :value="old('slug_fr',$post->slug_fr)"/>
                        <x-admin.forms.input name="image_fr" :title="__('forms.picture')" type="file" :value="old('image_fr')"/>
                        <img {{photo_attributes($post->image_fr ?: $post->image,'250px')}} alt="" class="rounded" style="width: 250px">

                        <x-admin.forms.text-area :value="old('content_fr',$post->content_fr)" name="content_fr" id="content_fr" :title="__('forms.article-content')" />


                    </div>

                </div>
                <button type="submit" class="btn btn-primary w-100">{{__('forms.edit')}}</button>
            </form>

        </div>
    </div>


    <x-admin.editors :fields="['content' => 'ar', 'content_en' => 'en', 'content_fr' => 'fr']"/>
    <script src="{{asset('assets/js/assistant.js')}}?v={{filemtime(public_path('assets/js/assistant.js'))}}"></script>
@endsection
