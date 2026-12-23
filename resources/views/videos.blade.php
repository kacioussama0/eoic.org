@extends('blog-layout.app')
@section('title',__('forms.videos'))

@section('content')




    <x-page-header :title="__('forms.videos')"/>

    <section class="py-5">

       <div class="container">

               <div class="video-grid">
                   @foreach($videos as $video)
                       <x-video :video="$video"/>
                   @endforeach
               </div>

            {{$videos->links()}}

           </div>


    </section>



@endsection
