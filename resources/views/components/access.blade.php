{{-- Reading aids: the dialog behind the person icon in the header, and the bar shown while a page is read aloud. --}}
<dialog class="access" id="access" aria-labelledby="access-title">
    <form method="dialog">
        <header>
            <h2 id="access-title">{{__('access.title')}}</h2>
            <button class="icon-button" aria-label="{{__('home.close')}}"><iconify-icon icon="ph:x"></iconify-icon></button>
        </header>

        <button type="button" class="access__listen" data-listen hidden><iconify-icon icon="ph:speaker-high"></iconify-icon> {{__('access.listen_page')}}</button>

        <label class="access__voice" hidden>{{__('access.voice')}} <select name="voice"></select></label>

        <fieldset class="access__sizes">
            <legend>{{__('access.size')}}</legend>
            @foreach([1, 1.15, 1.3, 1.5] as $size)
                <label><input type="radio" name="size" value="{{$size}}" @checked($size == 1)> <span dir="ltr">{{$size * 100}}%</span></label>
            @endforeach
        </fieldset>

        @foreach(['contrast', 'links', 'spacing', 'still'] as $wish)
            <label class="access__wish">
                <span>{{__("access.$wish")}} <small id="access-{{$wish}}">{{__("access.{$wish}_about")}}</small></span>
                <input type="checkbox" role="switch" name="{{$wish}}" aria-label="{{__("access.$wish")}}" aria-describedby="access-{{$wish}}">
            </label>
        @endforeach

        <button type="reset" class="access__reset">{{__('access.reset')}}</button>
    </form>
</dialog>

<div class="listen-bar" id="listen-bar" role="group" aria-label="{{__('access.listening')}}" hidden
     data-text="{{json_encode(['play' => __('access.play'), 'pause' => __('access.pause'), 'end' => __('access.end'), 'no_voice' => __('access.no_voice'), 'silent' => __('access.silent'), 'new_tab' => __('access.new_tab')])}}">
    <button type="button" class="icon-button" data-toggle aria-label="{{__('access.pause')}}"><iconify-icon icon="ph:pause-fill"></iconify-icon></button>
    <button type="button" class="icon-button" data-stop aria-label="{{__('access.stop')}}"><iconify-icon icon="ph:stop-fill"></iconify-icon></button>
    <span>{{__('access.listening')}}</span>
    <label>{{__('access.speed')}}
        <select data-speed dir="ltr">@foreach([0.75, 1, 1.25, 1.5] as $speed)<option value="{{$speed}}" @selected($speed == 1)>{{$speed}}×</option>@endforeach</select>
    </label>
</div>
<p class="visually-hidden" id="announcer" role="status"></p>
