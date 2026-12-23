@extends('admin.layouts.app')
@section('title',__('forms.members'))

@section('content')

    <x-admin.toolbar :create="route('users.create')" :label="__('forms.add-members')"/>

    <x-admin.table :records="$users" :columns="[__('forms.full-name') => 'is-wide', __('forms.email') => '', __('forms.articles') => '', __('admin.date') => '']">
        @foreach($users as $user)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$user->avatar" shape="round"/><a href="{{route('users.edit',$user)}}" dir="auto">{{$user->name}}</a></div></td>
                <td><a href="mailto:{{$user->email}}" dir="ltr">{{$user->email}}</a></td>
                <td><a href="{{route('author',$user->id)}}">{{$user->posts_count}}</a></td>
                <td><x-admin.date :value="$user->created_at"/></td>
                <x-admin.actions :name="$user->name" :edit="route('users.edit',$user)" :delete="route('users.destroy',$user)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
