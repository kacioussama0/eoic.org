@extends('admin.layouts.app')
@section('title',__('forms.tags'))

@section('content')

    <x-admin.toolbar :create="route('tags.create')" :label="__('forms.add-tag')"/>

    <x-admin.table :records="$tags" :columns="['العربية' => 'is-wide', 'English' => '', 'Français' => '', __('admin.date') => '']">
        @foreach($tags as $tag)
            <tr>
                <td class="is-wide"><a href="{{route('tags.edit',$tag)}}">{{$tag->name}}</a></td>
                <td dir="auto">{{$tag->name_en}}</td>
                <td dir="auto">{{$tag->name_fr}}</td>
                <td><x-admin.date :value="$tag->created_at"/></td>
                <x-admin.actions :name="$tag->name" :view="$tag->url()" :edit="route('tags.edit',$tag)" :delete="route('tags.destroy',$tag)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
