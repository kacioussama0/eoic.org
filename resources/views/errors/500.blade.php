@php
    $settings = \App\Models\Setting::current()
@endphp
@extends('blog-layout.app')
@section('title',__('forms.something-wrong'))



@section('content')

    <div class="container text-center py-5 ">
        <iconify-icon icon="ph:shield-warning-light" class="mb-5 text-danger" style="font-size: 10em"></iconify-icon>
        <h3 class="display-1 py-3 mb-5">{{__('forms.something-wrong')}}</h3>
        <a class="btn btn-outline-primary border-0 btn-lg" href="{{localized_url()}}">{{__('forms.back-to-home')}}</a>
    </div>
@endsection
