@props(['create' => null, 'label' => null])
<div class="admin-toolbar">
    @if($create)
        <a href="{{$create}}" class="btn btn-primary"><iconify-icon icon="ph:plus"></iconify-icon> {{$label}}</a>
    @endif
    {{$slot}}
</div>
