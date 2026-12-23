@extends('admin.layouts.app')
@section('title',__('forms.list-of-requests'))

@section('content')

    <x-admin.table :records="$joins" :columns="[__('forms.full-name') => 'is-wide', __('forms.phone') => '', __('forms.dob') => '', __('forms.gender') => '', __('forms.cv') => '', __('admin.date') => '']">
        @foreach($joins as $join)
            <tr>
                <td class="is-wide"><strong dir="auto">{{$join->name}}</strong><br><a href="mailto:{{$join->email}}" dir="ltr">{{$join->email}}</a></td>
                <td><a href="tel:{{$join->phone}}" dir="ltr">{{$join->phone}}</a></td>
                <td>{{$join->dob}}</td>
                <td>{{['ذكر' => __('forms.male'), 'أنثى' => __('forms.female'), 'أتثى' => __('forms.female')][$join->gender] ?? $join->gender}}</td>
                <td><a href="{{storage_url($join->cv)}}" class="btn btn-sm btn-outline-primary" download><iconify-icon icon="ph:download-simple"></iconify-icon> {{__('forms.download')}}</a></td>
                <td><x-admin.date :value="$join->created_at"/></td>
                <x-admin.actions :name="$join->name" :delete="route('join-us.destroy',$join->id)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
