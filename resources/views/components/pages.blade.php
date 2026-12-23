{{-- Pagination used by every list, public and staff. --}}
@if($paginator->hasPages())
    <nav class="pages" aria-label="{{__('pagination.pages')}}">
        @if($paginator->onFirstPage())
            <span class="pages__step" aria-disabled="true"><iconify-icon icon="ph:caret-left"></iconify-icon><span>{{__('pagination.previous')}}</span></span>
        @else
            <a class="pages__step" href="{{$paginator->currentPage() == 2 ? preg_replace('/[?&]page=1$/', '', $paginator->previousPageUrl()) : $paginator->previousPageUrl()}}" rel="prev"><iconify-icon icon="ph:caret-left"></iconify-icon><span>{{__('pagination.previous')}}</span></a>
        @endif

        <ol>
            @foreach($elements as $element)
                @if(is_string($element))
                    <li><span aria-hidden="true">…</span></li>
                @else
                    @foreach($element as $page => $url)
                        <li>
                            @if($page == $paginator->currentPage())
                                <span aria-current="page" aria-label="{{__('pagination.page', ['page' => $page])}}">{{$page}}</span>
                            @else
                                <a href="{{$page == 1 ? preg_replace('/[?&]page=1$/', '', $url) : $url}}" aria-label="{{__('pagination.page', ['page' => $page])}}">{{$page}}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ol>

        @if($paginator->hasMorePages())
            <a class="pages__step" href="{{$paginator->nextPageUrl()}}" rel="next"><span>{{__('pagination.next')}}</span><iconify-icon icon="ph:caret-right"></iconify-icon></a>
        @else
            <span class="pages__step" aria-disabled="true"><span>{{__('pagination.next')}}</span><iconify-icon icon="ph:caret-right"></iconify-icon></span>
        @endif

        <p>{{__('pagination.range', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()])}}</p>
    </nav>
@endif
