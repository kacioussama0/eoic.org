@props(['title', 'url'])
<div class="share-bar">
    <button type="button" class="share-bar__link" data-copy-link="{{$url}}" data-copied="{{__('home.link-copied')}}">
        <iconify-icon icon="ph:link-simple"></iconify-icon> <span>{{__('home.copy-link')}}</span>
    </button>
    <a class="icon-button" target="_blank" rel="noopener" href="https://api.whatsapp.com/send?text={{rawurlencode($title . ' ' . $url)}}" aria-label="WhatsApp"><iconify-icon icon="ph:whatsapp-logo-fill"></iconify-icon></a>
    <a class="icon-button" target="_blank" rel="noopener" href="https://www.facebook.com/sharer.php?u={{rawurlencode($url)}}" aria-label="Facebook"><iconify-icon icon="ph:facebook-logo-fill"></iconify-icon></a>
    <a class="icon-button" target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?text={{rawurlencode($title)}}&url={{rawurlencode($url)}}" aria-label="Twitter"><iconify-icon icon="ph:twitter-logo-fill"></iconify-icon></a>
</div>
