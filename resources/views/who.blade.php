@extends('blog-layout.app')
@section('title',__('home.who-we-are'))

<style>

    .fi:not(header .fi) {
        width: 100% !important;
        height: 150px !important;
    }

    header .fi {
        margin-bottom: 5px;
    }

    .card-header {
        background: #fff !important;
        text-align: center;
    }
</style>

@section('content')

    <x-page-header :title="__('home.who-we-are')"/>

    <div class="container py-5">

        


        <div class="accordion" id="accordionExample">
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingOne">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                        {{__('who.name')}}
                    </button>
                </h2>
                <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        <p class="display-5 text-center mb-0">{{$settings -> display_name()}}</p>
                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingTwo">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                        {{__('who.slogan')}}
                    </button>
                </h2>
                <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        <p class="display-6 mb-0">{{$settings->slogan()}}</p>

                    </div>
                </div>
            </div>
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingThree">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                        {{__('who.definition')}}

                    </button>
                </h2>
                <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        {!! $settings -> description() !!}

                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingFour">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                        {{__('who.vision')}}
                    </button>
                </h2>
                <div id="collapseFour" class="accordion-collapse collapse" aria-labelledby="headingThree" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        {!! $settings -> vision() !!}
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingFive">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                        {{__('who.goals')}}
                    </button>
                </h2>
                <div id="collapseFive" class="accordion-collapse collapse" aria-labelledby="headingFive" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        {!! $settings -> goals() !!}

                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingSix">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSix" aria-expanded="false" aria-controls="collapseSix">
                        {{__('who.our-values')}}
                    </button>
                </h2>
                <div id="collapseSix" class="accordion-collapse collapse" aria-labelledby="headingSix" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        {!! $settings -> values() !!}

                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header" id="headingSeven">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">
                        {{__('who.message')}}
                    </button>
                </h2>
                <div id="collapseSeven" class="accordion-collapse collapse" aria-labelledby="headingSeven" data-bs-parent="#accordionExample">
                    <div class="accordion-body">
                        {!! $settings -> message() !!}

                    </div>
                </div>
            </div>
        </div>


        <h2 class="h3 my-5" id="beneficiaries"><img src="{{asset('assets/imgs/zellig.svg')}}" style="width: 30px" alt="" class="me-2"> {{__('who.beneficiaries')}}</h2>

        {{-- The pictures follow the order of the list in lang/{locale}/who.php --}}
        @php $pictures = ['imams', 'centers', 'institutions', 'supporters', 'media', 'new-muslims', 'students']; @endphp
        <ul class="groups">
            @foreach(__('who.beneficiary-list') as $beneficiary => $work)
                <li>
                    <img src="{{asset('assets/imgs/groups/' . $pictures[$loop->index] . '.svg')}}" alt="" width="320" height="220" loading="lazy">
                    <h3>{{$beneficiary}}</h3>
                    <p>{{$work}}</p>
                </li>
            @endforeach
        </ul>



        <h2 class="h3 my-5" id="countries"><img src="{{asset('assets/imgs/zellig.svg')}}" style="width: 30px" alt="" class="me-2"> {{__('who.countries')}}</h2>

        <div class="country-grid">
                <div class="country"><i class="fi fi-ch"></i> {{__('who.switzerland')}}</div>

                <div class="country"><i class="fi fi-fr"></i> {{__('who.france')}}</div>

                <div class="country"><i class="fi fi-it"></i> {{__('who.italy')}}</div>

                <div class="country"><i class="fi fi-es"></i> {{__('who.spain')}}</div>

                <div class="country"><i class="fi fi-at"></i> {{__('who.austria')}}</div>

                <div class="country"><i class="fi fi-se"></i> {{__('who.sweden')}}</div>

                <div class="country"><i class="fi fi-de"></i> {{__('who.germany')}}</div>

                <div class="country"><i class="fi fi-cz"></i> {{__('who.czech')}}</div>

                <div class="country"><i class="fi fi-mt"></i> {{__('who.malta')}}</div>

                <div class="country"><i class="fi fi-mk"></i> {{__('who.macedonia')}}</div>

                <div class="country"><i class="fi fi-hu"></i> {{__('who.hungary')}}</div>

                <div class="country"><i class="fi fi-ua"></i> {{__('who.ukraine')}}</div>

                <div class="country"><i class="fi fi-ie"></i> {{__('who.ireland')}}</div>


                <div class="country"><i class="fi fi-dk"></i> {{__('who.denmark')}}</div>

                <div class="country"><i class="fi fi-gb"></i> {{__('who.britain')}}</div>


                <div class="country"><i class="fi fi-be"></i> {{__('who.belgium')}}</div>

                <div class="country"><i class="fi fi-ro"></i> {{__('who.romania')}}</div>

                <div class="country"><i class="fi fi-fi"></i> {{__('who.finland')}}</div>

            <div class="country"><i class="fi fi-xk"></i> {{__('who.kosovo')}}</div>


            <div class="country"><i class="fi fi-nl"></i> {{__('who.netherlands')}}</div>

        </div>


        <h2 class="h3 my-5" id="organisation-members"><img src="{{asset('assets/imgs/zellig.svg')}}" style="width: 30px" alt="" class="me-2"> {{__('home.organisation-members')}}</h2>

        <ul class="members">
            @foreach($members->sortBy('order') as $member)
                <li class="member">
                    <div class="member__photo">
                        <img {{photo_attributes($member->avatar, '(min-width: 1200px) 270px, (min-width: 576px) 45vw, 90vw')}} alt="" loading="lazy">
                    </div>
                    <h3>{{$member->full_name()}}</h3>
                    <p>{{$member->occupation()}}</p>
                </li>
            @endforeach
        </ul>

        <section class="faq" aria-labelledby="faq-title">
            <h2 class="h3 my-5" id="faq-title"><img src="{{asset('assets/imgs/zellig.svg')}}" style="width: 30px" alt="" class="me-2"> {{__('seo.faq.title')}}</h2>
            @foreach($questions as $question => $answer)
                <h3>{{$question}}</h3>
                <p>{{$answer}}</p>
            @endforeach
        </section>

    </div>



@endsection
