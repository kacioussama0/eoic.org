@extends('blog-layout.app')
@section('title',__('home.magazines'))
@section('content')



    <x-page-header :title="__('home.magazines')"/>




    <section class="py-5">

       <div class="container">
           <div class="book-grid">
               @foreach($magazines as $magazine)
                   <x-magazine :magazine="$magazine"/>
               @endforeach
           </div>
           {{$magazines->links()}}
       </div>

    </section>



@endsection

