@props(['name', 'title', 'current' => null])
{{-- Photo upload, with the photo in use now below it. --}}
<div class="form-group">
    <label for="{{$name}}" class="form-label">{{$title}}</label>
    <input type="file" name="{{$name}}" id="{{$name}}" accept=".jpg,.jpeg,.png,.gif,.webp,.svg" class="form-control @error($name) is-invalid @enderror">
    @error($name)
    <span class="text-danger d-block">{{$message}}</span>
    @enderror
    @if($current)
        <img {{photo_attributes($current,'250px')}} alt="" class="form-photo">
    @endif
</div>
