@props(['fields'])
{{-- Text editors for the given fields (name => language). Settings: public/assets/js/editor.js --}}
<link rel="stylesheet" href="{{asset('assets/ckeditor/ckeditor5.css')}}">
<script src="{{asset('assets/ckeditor/ckeditor5.js')}}"></script>
@if(app()->getLocale() != 'en')
    <script src="{{asset('assets/ckeditor/' . app()->getLocale() . '.js')}}"></script>
@endif
<script src="{{asset('assets/js/editor.js')}}?v={{filemtime(public_path('assets/js/editor.js'))}}"
        data-fields="{{json_encode($fields)}}" data-language="{{app()->getLocale()}}"
        data-upload="{{route('posts.uploadImage')}}?_token={{csrf_token()}}"
        data-texts="{{json_encode(['new-tab' => __('ai.new-tab'), 'words' => __('ai.words'), 'uploading' => __('ai.uploading')])}}"></script>
