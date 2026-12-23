@props(['video'])
@php $youtubeId = $video->youtubeId(); @endphp
{{-- The link works on its own; the script in the layout plays YouTube videos in place. --}}
<a class="video" href="{{$video->url}}" target="_blank" rel="noopener" @if($youtubeId) data-youtube="{{$youtubeId}}" @endif>
    <span class="video__frame @if(!$youtubeId) pattern-bg @endif">
        @if($youtubeId)
            <img src="https://i.ytimg.com/vi/{{$youtubeId}}/hqdefault.jpg" alt="" loading="lazy">
        @endif
        <span class="video__play"><iconify-icon icon="ph:play-fill"></iconify-icon></span>
    </span>
    <span class="video__title" dir="auto">{{$video->title}}</span>
</a>
