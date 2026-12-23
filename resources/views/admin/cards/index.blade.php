@extends('admin.layouts.app')
@section('title',__('forms.cards'))

@section('content')

    <x-admin.toolbar :create="route('cards.create')" :label="__('forms.add-card')"/>

    <x-admin.table :records="$cards" :columns="['العربية' => '', 'English' => '', 'Français' => '', __('forms.published') => '', __('admin.date') => '']">
        @foreach($cards as $card)
            <tr>
                <td><x-admin.thumb :path="$card->image" shape="large"/></td>
                <td><x-admin.thumb :path="$card->image_en" shape="large"/></td>
                <td><x-admin.thumb :path="$card->image_fr" shape="large"/></td>
                <td><x-admin.status :on="$card->is_published"/></td>
                <td><x-admin.date :value="$card->created_at"/></td>
                <x-admin.actions :name="__('forms.cards') . ' ' . $card->id" :edit="route('cards.edit',$card)" :delete="route('cards.destroy',$card)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
