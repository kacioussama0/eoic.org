@extends('admin.layouts.app')
@section('title',__('forms.magazines'))

@section('content')

    <x-admin.toolbar :create="route('magazines.create')" :label="__('forms.add-magazines')"/>

    <x-admin.table :records="$magazines" :columns="[__('forms.title') => 'is-wide', __('admin.languages') => '', __('forms.published') => '', __('admin.date') => '']">
        @foreach($magazines as $magazine)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$magazine->thumbnail" shape="cover"/><a href="{{route('magazines.edit',$magazine)}}" dir="auto">{{$magazine->titleIn('ar') ?? $magazine->title()}}</a></div></td>
                <td><x-admin.languages :record="$magazine" column="book"/></td>
                <td><x-admin.status :on="$magazine->is_published"/></td>
                <td><x-admin.date :value="$magazine->created_at"/></td>
                <x-admin.actions :name="$magazine->title" :view="$magazine->is_published && $magazine->locales() ? $magazine->url() : null" :edit="route('magazines.edit',$magazine)" :delete="route('magazines.destroy',$magazine)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
