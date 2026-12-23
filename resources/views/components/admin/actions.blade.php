@props(['name' => '', 'view' => null, 'edit' => null, 'restore' => null, 'delete' => null, 'note' => __('admin.forever')])
<td class="admin-actions">
    <div>
        @if($view)
            <a class="action" href="{{$view}}" target="_blank" title="{{__('admin.view')}}" aria-label="{{__('admin.view')}}: {{$name}}"><iconify-icon icon="ph:eye"></iconify-icon></a>
        @endif
        @if($edit)
            <a class="action" href="{{$edit}}" title="{{__('forms.edit')}}" aria-label="{{__('forms.edit')}}: {{$name}}"><iconify-icon icon="ph:pencil-simple"></iconify-icon></a>
        @endif
        @if($restore)
            <form action="{{$restore}}" method="POST">
                @csrf
                @method('PATCH')
                <button class="action" title="{{__('forms.restore')}}" aria-label="{{__('forms.restore')}}: {{$name}}"><iconify-icon icon="ph:arrow-counter-clockwise"></iconify-icon></button>
            </form>
        @endif
        @if($delete)
            <form action="{{$delete}}" method="POST" data-confirm="{{$name}}" data-note="{{$note}}" data-action="{{__('forms.delete')}}">
                @csrf
                @method('DELETE')
                <button class="action action--danger" title="{{__('forms.delete')}}" aria-label="{{__('forms.delete')}}: {{$name}}"><iconify-icon icon="ph:trash"></iconify-icon></button>
            </form>
        @endif
    </div>
</td>
