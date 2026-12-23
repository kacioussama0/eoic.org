@extends('admin.layouts.app')
@section('title',__('forms.latest-news'))

@section('content')

    <x-admin.toolbar :create="route('news.create')" :label="__('forms.add-news')"/>

    <x-admin.table :records="$news" :columns="[__('forms.news') => 'is-wide', __('admin.languages') => '', __('forms.published') => '', __('admin.date') => '']">
        @foreach($news as $new)
            <tr>
                <td class="is-wide"><a href="{{route('news.edit',$new)}}" dir="auto">{{$new->title}}</a></td>
                <td><x-admin.languages :record="$new"/></td>
                <td><x-admin.status :on="$new->is_published"/></td>
                <td><x-admin.date :value="$new->created_at"/></td>
                <x-admin.actions :name="$new->title" :edit="route('news.edit',$new)" :delete="route('news.destroy',$new)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
