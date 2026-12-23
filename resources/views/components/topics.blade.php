@props(['topics', 'title'])
@if(count($topics))
    <section class="topics" aria-labelledby="topics">
        <x-section-head id="topics" :title="$title"/>
        <nav class="article-tags" aria-labelledby="topics">
            @foreach($topics as $topic)
                <a href="{{$topic->url()}}">{{$topic->name()}}</a>
            @endforeach
        </nav>
    </section>
@endif
