@props(['record', 'column' => 'title'])
<span class="language-chips">
    @foreach(['ar' => $column, 'en' => $column . '_en', 'fr' => $column . '_fr'] as $code => $field)
        @php $ready = filled($record->$field) && $record->$field !== 'null'; @endphp
        <span @class(['is-missing' => !$ready]) @if(!$ready) title="{{__('admin.missing')}}" @endif>{{strtoupper($code)}}@if(!$ready)<span class="visually-hidden"> {{__('admin.missing')}}</span>@endif</span>
    @endforeach
</span>
