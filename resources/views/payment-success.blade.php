@extends('blog-layout.app')
@section('title',__('seo.donate.title'))




@section('content')

    <div class="container text-center py-5 ">
        <img src="{{asset('assets/imgs/donate.svg')}}" alt="" style="max-width: 200px" class="mb-3" >
        <h1 class="display-4 py-3 mb-3">{{__('seo.donation.thanks')}}</h1>
        <a class="btn btn-outline-primary border-0 btn-lg" href="{{localized_url()}}">{{__('forms.back-to-home')}}</a>


    </div>

@endsection
