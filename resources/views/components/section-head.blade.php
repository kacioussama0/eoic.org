@props(['id', 'title', 'url' => null])
<div class="category-head">
    <h2 class="heading-section position-relative {{app()->getLocale() == 'ar' ? 'special-heading-ar' : 'special-heading'}}" id="{{$id}}">{{$title}}</h2>
    @if($url)<a href="{{$url}}" aria-label="{{__('home.more')}}: {{$title}}">{{__('home.more')}}</a>@endif
</div>
