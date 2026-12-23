@props(['records', 'columns', 'empty' => null])
{{-- $columns: heading => css class. The action column is added at the end. --}}
@if(count($records))
    <div class="admin-table">
        <div class="table-responsive" tabindex="0" role="region" aria-label="@yield('title')">
            <table>
                <thead>
                <tr>
                    @foreach($columns as $heading => $class)
                        <th scope="col" class="{{$class}}">{{$heading}}</th>
                    @endforeach
                    <th scope="col" class="admin-actions">{{__('forms.procedures')}}</th>
                </tr>
                </thead>
                <tbody>{{$slot}}</tbody>
            </table>
        </div>
        @if($records instanceof \Illuminate\Contracts\Pagination\Paginator && $records->hasPages())
            <div class="admin-table__pages">{{$records->links()}}</div>
        @endif
    </div>
@else
    <div class="admin-empty">
        <iconify-icon icon="ph:tray"></iconify-icon>
        <h2>{{$empty ?? __('admin.nothing')}}</h2>
        @if(!$empty)<p>{{__('admin.nothing-text')}}</p>@endif
    </div>
@endif
