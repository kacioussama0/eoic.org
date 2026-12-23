@props(['locale', 'value' => ''])
<div class="form-group mb-3">
    <label for="slug_{{$locale}}" class="form-label">{{__('ai.slug')}}</label>
    <input type="text" name="slug_{{$locale}}" id="slug_{{$locale}}" dir="ltr" maxlength="255" value="{{$value}}" aria-describedby="slug_{{$locale}}_help"
           class="form-control @error("slug_$locale") is-invalid @enderror">
    <small id="slug_{{$locale}}_help">{{__('ai.slug-help')}}</small>
    @error("slug_$locale")
    <span class="text-danger d-block">{{$message}}</span>
    @enderror
</div>
