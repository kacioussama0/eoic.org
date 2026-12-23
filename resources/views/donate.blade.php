@extends('blog-layout.app')
@section('title',__('seo.donate.title'))




@section('content')

    <div class="container-lg">
        <h1 class="pt-5 text-center">{{__('forms.donate-to-organisation')}}</h1>

        <img src="{{asset('assets/imgs/ahseno-ayah.svg')}}" alt="وَأَحْسِنُوا إِنَّ اللَّهَ يُحِبُّ الْمُحْسِنِينَ" lang="ar" class="mx-auto d-block img-fluid my-5">





        <div class="row justify-content-center align-items-center">

            <div class="col-md-7">
                <img src="{{asset('assets/imgs/donate.svg')}}" alt="" class="img-fluid">
            </div>

            <div class="col-md-5">
                <div class="card border rounded-4 my-5 shadow-sm">
                    <h2 class="h3 card-header bg-transparent text-center p-3">
                        {{__('seo.donation.title')}}
                    </h2>
                    <div class="card-body">
                        <p class="text-muted text-center">
                            {{__('seo.donation.text')}}
                        </p>
                        <div id="donate-button-container ">
                            <div id="donate-button" class="d-flex justify-content-center"></div>
                        </div>

                    </div>
                </div>
            </div>


        </div>

    </div>


@endsection

@section('scripts')

        <script src="https://www.paypalobjects.com/donate/sdk/donate-sdk.js" charset="UTF-8"></script>
        <script>
            PayPal.Donation.Button({
                env:'production',
                hosted_button_id:'X3HWJZC5KPT4U',
                image: {
                    alt:'Donate with PayPal button',
                    title:'Donate Now',
                }
            }).render('#donate-button');
        </script>

@endsection
