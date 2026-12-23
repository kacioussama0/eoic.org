@extends('admin.layouts.app')
@section('title',__('forms.messages'))

@section('content')

    @if(count($messages))
        <x-admin.toolbar>
            <form action="{{route('removeAllMessages')}}" method="POST" data-confirm="{{__('forms.delete-all-message')}} ({{$messages->total()}})" data-note="{{__('admin.forever')}}" data-action="{{__('forms.delete-all-message')}}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger"><iconify-icon icon="ph:trash"></iconify-icon> {{__('forms.delete-all-message')}}</button>
            </form>
        </x-admin.toolbar>
    @endif

    <x-admin.table :records="$messages" :columns="[__('forms.full-name') => '', __('forms.message') => 'is-wide', __('admin.date') => '']">
        @foreach($messages as $message)
            <tr class="is-top">
                <td><strong dir="auto">{{$message->name}}</strong><br><a href="mailto:{{$message->email}}?subject={{rawurlencode('Re: ' . $message->subject)}}" title="{{__('admin.reply')}}" dir="ltr">{{$message->email}}</a></td>
                <td class="is-wide" dir="auto"><strong>{{$message->subject}}</strong><p class="cell-text">{{$message->message}}</p></td>
                <td><x-admin.date :value="$message->created_at"/></td>
                <x-admin.actions :name="$message->subject" :delete="route('messages.destroy',$message->id)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
