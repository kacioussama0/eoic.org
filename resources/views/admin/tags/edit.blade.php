@extends('admin.layouts.app')
@section('title',__('forms.edit-tag'))



@section('content')

    <x-admin.assistant :fields="['name']"/>

    <form action="{{route('tags.update',$tag)}}" method="POST">

        @csrf
        @method('PATCH')
        <x-admin.forms.input name="name" :title="__('forms.tag-in-ar')" type="text" :value="$tag->name"/>
        <x-admin.forms.input name="name_fr" :title="__('forms.tag-in-fr')" type="text" :value="$tag->name_fr"/>
        <x-admin.forms.input name="name_en" :title="__('forms.tag-in-en')" type="text" :value="$tag->name_en"/>





        <button class="btn btn-primary w-100">{{__('forms.edit-tag')}}</button>

    </form>



@endsection
