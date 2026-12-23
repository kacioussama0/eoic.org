@props(['on'])
<span class="status {{$on ? 'status--on' : ''}}">{{$on ? __('admin.published') : __('admin.draft')}}</span>
