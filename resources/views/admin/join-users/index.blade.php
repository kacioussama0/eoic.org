@extends('admin.layouts.app')
@section('title',__('forms.office-members'))

@section('content')

    <x-admin.toolbar :create="route('organization-members.create')" :label="__('forms.add-members')"/>

    <x-admin.table :records="$users" :columns="[__('forms.full-name') => 'is-wide', __('forms.latin-name') => '', __('forms.profession') => '', __('admin.date') => '']">
        @foreach($users as $user)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$user->avatar" shape="round"/><a href="{{route('organization-members.edit',$user)}}">{{$user->name}}</a></div></td>
                <td dir="auto">{{$user->name_latin}}</td>
                <td>{{$user->occupation}}</td>
                <td><x-admin.date :value="$user->created_at"/></td>
                <x-admin.actions :name="$user->name" :edit="route('organization-members.edit',$user)" :delete="route('organization-members.destroy',$user)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
