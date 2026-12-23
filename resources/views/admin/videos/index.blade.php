@extends('admin.layouts.app')
@section('title',__('forms.videos'))

@section('content')

    <x-admin.toolbar :create="route('videos.create')" :label="__('forms.add-video')"/>

    <x-admin.table :records="$videos" :columns="[__('forms.title') => 'is-wide', __('forms.published') => '', __('admin.date') => '']">
        @foreach($videos as $video)
            <tr>
                <td class="is-wide"><div class="cell-media">
                    @if($video->youtubeId())<img class="thumb thumb--video" src="https://i.ytimg.com/vi/{{$video->youtubeId()}}/default.jpg" alt="" loading="lazy">@endif
                    <a href="{{route('videos.edit',$video)}}" dir="auto">{{$video->title}}</a></div></td>
                <td><x-admin.status :on="$video->is_published"/></td>
                <td><x-admin.date :value="$video->created_at"/></td>
                <x-admin.actions :name="$video->title" :view="$video->url" :edit="route('videos.edit',$video)" :delete="route('videos.destroy',$video)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
