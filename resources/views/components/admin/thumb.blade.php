@props(['path', 'shape' => 'square'])
@if(storage_url($path))
    <img class="thumb thumb--{{$shape}}" {{photo_attributes($path,'110px')}} alt="" loading="lazy">
@else
    <span class="thumb thumb--{{$shape}} thumb--empty"><iconify-icon icon="ph:{{$shape == 'round' ? 'user-fill' : 'files'}}"></iconify-icon></span>
@endif
