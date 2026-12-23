@extends('admin.layouts.app')
@section('title',__('home.categories'))

@section('content')

    <x-admin.toolbar :create="route('categories.create')" :label="__('forms.add-category')"/>

    <x-admin.table :records="$categories" :columns="['العربية' => 'is-wide', 'English' => '', 'Français' => '', __('forms.articles') => '', __('admin.date') => '']">
        @foreach($categories as $category)
            <tr>
                <td class="is-wide"><a href="{{route('categories.edit',$category)}}">{{$category->name}}</a></td>
                <td dir="auto">{{$category->name_en}}</td>
                <td dir="auto">{{$category->name_fr}}</td>
                <td>{{$category->posts_count}}</td>
                <td><x-admin.date :value="$category->created_at"/></td>
                <x-admin.actions :name="$category->name" :view="$category->url()" :edit="route('categories.edit',$category)" :delete="route('categories.destroy',$category)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
