@props(['post', 'layout' => 'grid'])
@php
    $link = $post->url();
    $shareLink = $post->shortUrl();
    $image = $post->imagePath();
    $excerpt = $post->excerpt();
@endphp
<article class="post-card post-card--{{$layout}}">
    <div class="post-card__media @if(!$image) post-card__media--empty pattern-bg @endif">
        <img @if($image) {{photo_attributes($image,$layout == 'row' ? '(min-width: 992px) 400px, 100vw' : ($layout == 'compact' ? '(min-width: 992px) 220px, 40vw' : '(min-width: 992px) 420px, 100vw'))}} @else src="{{asset('assets/imgs/logo-white.svg')}}" @endif alt="" loading="lazy">
    </div>

    <div class="post-card__body">
        @if($post->category)
            <a href="{{$post->category->url()}}" class="post-card__category">{{$post->category->name()}}</a>
        @endif

        <h3 class="post-card__title"><a href="{{$link}}">{{$post->title()}}</a></h3>

        @if($excerpt && $layout != 'compact')
            <p class="post-card__excerpt">{{$excerpt}}</p>
        @endif

        @if($layout == 'row' && count($post->tags))
            <div class="post-card__tags">
                @foreach($post->tags->filter(fn ($tag) => filled($tag->name())) as $tag)
                    <a href="{{$tag->url()}}">#{{$tag->name()}}</a>
                @endforeach
            </div>
        @endif

        <div class="post-card__footer">
            <time datetime="{{$post->created_at->toDateString()}}" title="{{$post->created_at->diffForHumans()}}">{{$post->created_at->translatedFormat('j F Y')}}</time>

            @if($layout != 'compact')
            <div class="dropup">
                <button class="icon-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{__('forms.share')}}: {{$post->title()}}">
                    <iconify-icon icon="ph:share-network"></iconify-icon>
                </button>
                <ul class="dropdown-menu dropdown-menu-end site-menu">
                    <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?text={{rawurlencode($post->title() . ' ' . $shareLink)}}"><iconify-icon icon="ph:whatsapp-logo-fill" style="color: #25D366"></iconify-icon> WhatsApp</a></li>
                    <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://www.facebook.com/sharer.php?u={{rawurlencode($shareLink)}}"><iconify-icon icon="ph:facebook-logo-fill" style="color: #4267B2"></iconify-icon> Facebook</a></li>
                    <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://www.facebook.com/dialog/send?app_id=5303202981&display=popup&link={{rawurlencode($shareLink)}}&redirect_uri={{rawurlencode($shareLink)}}"><iconify-icon icon="ph:messenger-logo-fill" style="color: #00B2FF"></iconify-icon> Messenger</a></li>
                    <li><a class="dropdown-item" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text={{rawurlencode($post->title())}}&url={{rawurlencode($shareLink)}}"><iconify-icon icon="ph:twitter-logo-fill" style="color: #1DA1F2"></iconify-icon> Twitter</a></li>
                    <li><button class="dropdown-item" type="button" data-copy-link="{{$shareLink}}" data-copied="{{__('home.link-copied')}}"><iconify-icon icon="ph:link-simple"></iconify-icon> <span>{{__('home.copy-link')}}</span></button></li>
                </ul>
            </div>
            @endif
        </div>
    </div>
</article>
