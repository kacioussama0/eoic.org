<footer id="footer" class="site-footer">
    <div class="site-footer__frieze pattern-bg" aria-hidden="true"></div>

    <div class="container-lg">
        <div class="site-footer__grid">
            <div class="site-footer__about">
                {{-- The logo doubles as the staff entrance. --}}
                <a rel="nofollow" href="{{route('login')}}" class="site-footer__logo"><img src="{{asset('assets/imgs/logo-white.svg')}}" alt="{{__('home.staff-login')}}" width="84" height="86"></a>
                <h2>{{$settings->display_name()}}</h2>
                <div class="site-footer__text">{!! $settings->description() !!}</div>
            </div>

            <nav aria-labelledby="footer-shortcuts">
                <h3 id="footer-shortcuts">{{__('home.shortcuts')}}</h3>
                <ul>
                    <li><a href="{{localized_url('who-we-are')}}">{{__('home.who-we-are')}}</a></li>
                    <li><a href="{{localized_url('books')}}">{{__('home.magazines')}}</a></li>
                    <li><a href="{{localized_url('videos')}}">{{__('home.videos')}}</a></li>
                    <li><a href="{{localized_url('join-us')}}">{{__('home.join-us')}}</a></li>
                    <li><a href="{{localized_url('volunteer')}}">{{__('home.volunteer')}}</a></li>
                </ul>
            </nav>

            <div>
                <h3>{{__('home.contact-us')}}</h3>
                <ul class="site-footer__contact">
                    @if($settings->phone)
                        <li><iconify-icon icon="ph:phone-light"></iconify-icon><a href="tel:{{preg_replace('/[^0-9+]/', '', $settings->phone)}}" dir="ltr">{{$settings->phone}}</a></li>
                    @endif
                    @if($settings->email)
                        <li><iconify-icon icon="ph:envelope-simple-light"></iconify-icon><a href="mailto:{{$settings->email}}" dir="ltr">{{$settings->email}}</a></li>
                    @endif
                    @if($settings->address)
                        <li><iconify-icon icon="ph:map-pin-light"></iconify-icon><a href="https://goo.gl/maps/GYL96BCX7LhZZY7a7" target="_blank" rel="noopener">{{$settings->address}}</a></li>
                    @endif
                </ul>
                <a href="{{localized_url('contact')}}" class="site-footer__button">{{__('home.contact-us')}}</a>
            </div>
        </div>

        <div class="site-footer__bottom">
            <p>{{__('forms.all-right-reserved-by')}} {{date('Y')}} &copy; {{$settings->display_name()}}</p>
            @include('blog-layout.social')
        </div>
    </div>
</footer>
