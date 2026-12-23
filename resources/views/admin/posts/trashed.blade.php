@extends('admin.layouts.app')
@section('title',__('forms.deleted-articles'))

@section('content')

    <x-admin.table :records="$trashedPosts" :columns="[__('forms.title') => 'is-wide', __('forms.category') => '', __('admin.languages') => '', __('admin.date') => '']">
        @foreach($trashedPosts as $post)
            <tr>
                <td class="is-wide"><div class="cell-media"><x-admin.thumb :path="$post->image"/><span dir="auto">{{$post->titleIn('ar') ?? $post->title}}</span></div></td>
                <td>{{$post->category?->name}}</td>
                <td><x-admin.languages :record="$post"/></td>
                <td><x-admin.date :value="$post->created_at"/></td>
                <x-admin.actions :name="$post->title" :restore="route('posts.restore',$post->id)" :delete="route('posts.delete',$post->id)"/>
            </tr>
        @endforeach
    </x-admin.table>

@endsection
