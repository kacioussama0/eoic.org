@extends('admin.layouts.app')
@section('title',__('forms.add-magazines'))



@section('content')

    <x-admin.assistant :fields="['title']"/>

    @livewire('magazine.create')


@endsection
