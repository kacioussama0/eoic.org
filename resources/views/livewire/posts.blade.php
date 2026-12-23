<div class="mt-5">
    <div class="row">
        <div class="post-list">
@foreach($posts as $post)

            @if($post->title() != null )

                <x-article :post="$post" layout="row"/>
            @endif

        @endforeach
</div>


    </div>
    @if($visible)
        <button class="btn btn-lg btn-primary mx-auto my-3 rounded-0 d-block" wire:click="showMore">
            {{__('home.more')}}
        </button>
    @endif
    <p class="placeholder-glow" wire:loading>
        <span class="placeholder"></span>
        <span class="placeholder"></span>
        <span class="placeholder "></span>
        <span class="placeholder"></span>
        <span class="placeholder"></span>
    </p>

</div>
