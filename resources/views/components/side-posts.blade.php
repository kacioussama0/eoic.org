@props(['title', 'url', 'posts'])
<section class="panel d-lg-block d-none">
    <div class="panel__head">
        <h2>{{$title}}</h2>
        <a href="{{$url}}" aria-label="{{__('home.more')}}: {{$title}}">{{__('home.more')}}</a>
    </div>
    <ul class="panel__posts">
        @foreach($posts as $post)
            @php $image = $post->imagePath(); @endphp
            <li>
                @if($image)
                    <img {{photo_attributes($image,'100px')}} alt="" loading="lazy">
                @endif
                <div>
                    <h3><a href="{{$post->url()}}">{{$post->title()}}</a></h3>
                    <time datetime="{{$post->created_at->toDateString()}}">{{$post->created_at->translatedFormat('j F Y')}}</time>
                </div>
            </li>
        @endforeach
    </ul>
</section>
