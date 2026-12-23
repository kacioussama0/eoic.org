@extends('admin.layouts.app')
@section('title',__('forms.projects'))

@section('content')

    <x-admin.toolbar :create="route('projects.create')" :label="__('forms.add-project')"/>

    <x-admin.table :records="$projects" :columns="[__('forms.project-name') => 'is-wide', __('forms.price') => '', __('admin.languages') => '', __('admin.date') => '']">
        @foreach($projects as $project)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$project->thumbnail"/><a href="{{route('projects.edit',$project)}}" dir="auto">{{$project->title}}</a></div></td>
                <td>{{$project->amount}} €</td>
                <td><x-admin.languages :record="$project"/></td>
                <td><x-admin.date :value="$project->created_at"/></td>
                <x-admin.actions :name="$project->title" :edit="route('projects.edit',$project)" :delete="route('projects.destroy',$project)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
