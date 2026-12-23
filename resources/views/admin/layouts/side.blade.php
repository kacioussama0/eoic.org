@php
    $super = auth()->user()->type == 'super_admin';
    $unread = auth()->user()->unreadNotifications->count();

    // Group => [label, address, icon, pattern of the pages it covers]
    $groups = [
        null => [
            [__('forms.statistics'), url('admin'), 'gauge', 'admin'],
        ],
        __('admin.content') => [
            [__('forms.articles'), route('posts.index'), 'article', 'admin/post*'],
            [__('forms.magazines'), route('magazines.index'), 'book', 'admin/magazines*'],
            [__('forms.videos'), route('videos.index'), 'video-camera', 'admin/videos*'],
            [__('forms.latest-news'), route('news.index'), 'megaphone', 'admin/news*'],
            [__('forms.cards'), route('cards.index'), 'cards', 'admin/cards*'],
            [__('home.categories'), route('categories.index'), 'folder', 'admin/categories*'],
            [__('forms.tags'), route('tags.index'), 'tag', 'admin/tags*'],
        ],
        __('admin.people') => array_filter([
            [__('forms.messages'), route('messages.index'), 'envelope-simple-light', 'admin/messages*', $unread],
            [__('forms.list-of-requests'), route('join-us.index'), 'user-plus', 'admin/join-us*'],
            [__('forms.office-members'), route('organization-members.index'), 'identification-card', 'admin/organization-members*'],
            $super ? [__('forms.members'), route('users.index'), 'users-three-fill', 'admin/users*'] : null,
        ]),
        __('admin.site') => array_filter([
            $super ? [__('forms.setting'), route('settings.index'), 'gear', 'admin/settings*'] : null,
            [__('forms.profile'), route('admin/profile'), 'user-circle', 'admin/profile*'],
        ]),
    ];
@endphp
<div class="offcanvas-xl offcanvas-start admin-side" tabindex="-1" id="sidebar" aria-label="{{__('admin.menu')}}">
    <div class="admin-side__brand">
        <img src="{{asset('assets/imgs/logo-white.svg')}}" alt="" width="48" height="49">
        <span>{{$settings?->display_name()}}</span>
        <button type="button" class="action d-xl-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="{{__('home.close')}}"><iconify-icon icon="ph:x"></iconify-icon></button>
    </div>
    <nav aria-label="{{__('admin.menu')}}">
        @foreach($groups as $group => $links)
            @if($group)<h2>{{$group}}</h2>@endif
            <ul>
                @foreach($links as $item)
                    <li><a href="{{$item[1]}}" @if(request()->is($item[3])) aria-current="page" @endif>
                        <iconify-icon icon="ph:{{$item[2]}}"></iconify-icon><span>{{$item[0]}}</span>
                        @if($item[4] ?? 0)<strong>{{$item[4]}}</strong>@endif
                    </a></li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</div>
