<div>

    <h1 class="display-4 text-center  border-0 text-primary">{{__('home.volunteer')}}</h1>


    <div class="card my-5 border-0">


        <div class="row align-items-center border border-primary border-0 rounded shadow-sm ">
            <div class="col-lg-5   border-primary p-3 order-2 order-lg-0">



                <div class="card-body">
                    <form wire:submit="send" enctype="multipart/form-data">
                        <p>{{__('access.required')}}</p>

                        <div class="row">

                            <div class="form-group  col-md-6  mb-1 ">

                                <label for="name" class="form-label">{{__('forms.full-name')}}</label>
                                <input type="text" name="name" id="name" placeholder="" class="form-control @error('name') is-invalid @enderror" aria-required="true" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror autocomplete="name" wire:model.live="name">

                                @error('name')
                                <span class="text-danger" id="name-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>




                            <div class="form-group  col-md-6 mb-1 ">

                                <label for="email" class="form-label">{{__('forms.email')}}</label>
                                <input type="email" name="email" id="email" placeholder="" class="form-control @error('email') is-invalid @enderror" aria-required="true" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror autocomplete="email" wire:model.live="email">

                                @error('email')
                                <span class="text-danger" id="email-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>


                            <div class="form-group  col-md-12 mb-1 ">

                                <label for="country" class="form-label">{{__('forms.country')}}</label>
                                <input type="text" name="country" id="country" placeholder="" class="form-control @error('country') is-invalid @enderror" aria-required="true" @error('country') aria-invalid="true" aria-describedby="country-error" @enderror autocomplete="country-name" wire:model.live="country">

                                @error('country')
                                <span class="text-danger" id="country-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>


                            <div class="form-group col-md-6 mb-1 ">

                                <label for="phone" class="form-label">{{__('forms.phone')}}</label>
                                <input type="tel" name="phone" id="phone" placeholder="" class="form-control @error('phone') is-invalid @enderror" aria-required="true" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror autocomplete="tel" wire:model.live="phone">

                                @error('phone' )
                                <span class="text-danger">{{__($message)}}</span>
                                @enderror

                            </div>

                            <div class="form-group  col-md-6 mb-1 ">

                                <label for="dob" class="form-label">{{__('forms.dob')}}</label>
                                <input type="date" name="dob" id="dob" placeholder="" class="form-control @error('dob') is-invalid @enderror" aria-required="true" @error('dob') aria-invalid="true" aria-describedby="dob-error" @enderror autocomplete="bday" wire:model.live="dob">

                                @error('dob')
                                <span class="text-danger" id="dob-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>


                            <div class="form-group  col-md-12 mb-1">

                                <span class="form-label d-block" id="gender-label">{{__('forms.gender')}}</span>

                            <div class="d-flex" role="radiogroup" aria-labelledby="gender-label">
                                <span class="form-check me-3">
                                    <label for="gender-male" class="form-check-label">{{__('forms.male')}}</label>
                                    <input type="radio" name="gender" id="gender-male" class="form-check-input  @error('gender') is-invalid @enderror" aria-required="true" @error('gender') aria-invalid="true" aria-describedby="gender-error" @enderror wire:model.live="gender" value="ذكر">
                                </span>

                                    <span class="form-check">
                                  <label for="gender-female" class="form-check-label">{{__('forms.female')}}</label>
                                <input type="radio" name="gender" id="gender-female" class="form-check-input @error('gender') is-invalid @enderror" aria-required="true" @error('gender') aria-invalid="true" aria-describedby="gender-error" @enderror wire:model.live="gender" value="أنثى">
                                </span>
                                </div>

                                @error('gender')
                                <span class="text-danger" id="gender-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>

                            <div class="form-group col-md-6 mb-1 ">

                                <label for="domain" class="form-label">{{__('forms.areas-of-volunteering')}}</label>
                                <input type="text" name="domain" id="domain" placeholder="" class="form-control @error('domain') is-invalid @enderror" aria-required="true" @error('domain') aria-invalid="true" aria-describedby="domain-error" @enderror wire:model.live="domain">

                                @error('domain' )
                                <span class="text-danger">{{__($message)}}</span>
                                @enderror

                            </div>


                            <div class="form-group col-md-6 mb-1">

                                <label for="time" class="form-label">{{__('forms.volunteer-time')}}</label>
                                <input type="text" name="time" id="time" placeholder="" class="form-control @error('phone') is-invalid @enderror" aria-required="true" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror autocomplete="tel" wire:model.live="time">

                                @error('time' )
                                <span class="text-danger">{{__($message)}}</span>
                                @enderror

                            </div>


                            <div class="form-group  col-md-12 mb-1">
                                <label for="cv">{{__('forms.cv')}}</label>
                                <input type="file" name="cv" id="cv" class="form-control @error('cv') is-invalid @enderror" aria-required="true" @error('cv') aria-invalid="true" aria-describedby="cv-error" @enderror wire:model="cv">
                                @error('cv')
                                <span class="text-danger" id="cv-error" role="alert">{{__($message)}}</span>
                                @enderror

                            </div>



                        </div>
                        <span class="d-flex">
                            <button type="submit" class="btn btn-outline-primary w-100 my-3">{{__('forms.send')}}
                            <div class="spinner-border text-primary" aria-hidden="true" wire:loading wire:target="send"></div>
                            </button>

                        </span>

                    </form>
                </div>


            </div>
            <div class="col-lg-7 ">
                <img src="{{asset('assets/imgs/volunteer.svg')}}" alt="" class="img-fluid">
            </div>

        </div>
    </div>
</div>
