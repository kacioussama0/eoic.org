@extends('admin.layouts.app')
@section('title',__('forms.site-settings'))



@section('content')

    <x-admin.assistant :fields="['blog_name', 'slogan', 'blog_description', 'vision', 'message', 'goals', 'values']"/>



    <div class="card">
        <div >

            <ul class="nav nav-tabs" id="myTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="home-tab" data-bs-toggle="tab" data-bs-target="#ar-tab" type="button" role="tab" aria-controls="home-tab-pane" aria-selected="true"><span lang="ar">العربية</span></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="profile-tab" data-bs-toggle="tab" data-bs-target="#en-tab" type="button" role="tab" aria-controls="profile-tab-pane" aria-selected="false"><span lang="en">English</span></button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="contact-tab" data-bs-toggle="tab" data-bs-target="#fr-tab" type="button" role="tab" aria-controls="contact-tab-pane" aria-selected="false"><span lang="fr">Français</span></button>
                </li>
            </ul>
            <form action="{{route('settings.update',$settings)}}" method="POST" enctype="multipart/form-data">


                @csrf

                @method('PATCH')

                <div class="tab-content p-3" id="myTabContent" >

                    <div class="tab-pane fade  show active" id="ar-tab" role="tabpanel" aria-labelledby="profile-tab" tabindex="0">



                        <x-admin.forms.input name="blog_name" :title="__('forms.site-name')" type="text" :value="$settings->blog_name"/>
                        <x-admin.forms.input name="slogan" :title="__('forms.slogan')" type="text" :value="$settings->slogan"/>
                        <x-admin.forms.text-area name="blog_description" :title="__('forms.description')"  :value="$settings->blog_description"/>
                        <x-admin.forms.text-area name="vision" :title="__('forms.vision')" type="text" :value="$settings->vision"/>
                        <x-admin.forms.text-area name="message" :title="__('forms.message')" type="text" :value="$settings->message"/>
                        <x-admin.forms.text-area name="goals" :title="__('forms.goals')"  :value="$settings->goals"/>
                        <x-admin.forms.text-area name="values" :title="__('forms.values')"  :value="$settings->values"/>

                        <x-admin.forms.input name="email" :title="__('forms.email')" type="email" :value="$settings->email"/>

                        <x-admin.forms.input name="phone" :title="__('forms.phone')" type="tel" :value="$settings->phone"/>
                        <x-admin.forms.input name="address" :title="__('forms.address')" type="text" :value="$settings->address"/>

                    </div>
                    <div class="tab-pane fade" id="en-tab" role="tabpanel" aria-labelledby="contact-tab" tabindex="0">


                        <x-admin.forms.input name="blog_name_en" :title="__('forms.site-name')" type="text" :value="$settings->blog_name_en"/>
                        <x-admin.forms.input name="slogan_en" :title="__('forms.slogan')" type="text" :value="$settings->slogan_en"/>
                        <x-admin.forms.text-area name="blog_description_en" :title="__('forms.description')"  :value="$settings->blog_description_en"/>
                        <x-admin.forms.text-area name="vision_en" :title="__('forms.vision')" type="text" :value="$settings->vision_en"/>
                        <x-admin.forms.text-area name="message_en" :title="__('forms.message')" type="text" :value="$settings->message_en"/>
                        <x-admin.forms.text-area name="goals_en" :title="__('forms.goals')"  :value="$settings->goals_en"/>
                        <x-admin.forms.text-area name="values_en" :title="__('forms.values')"  :value="$settings->values_en"/>

                    </div>
                    <div class="tab-pane fade" id="fr-tab" role="tabpanel" aria-labelledby="disabled-tab" tabindex="0">


                        <x-admin.forms.input name="blog_name_fr" :title="__('forms.site-name')" type="text" :value="$settings->blog_name_fr"/>
                        <x-admin.forms.input name="slogan_fr" :title="__('forms.slogan')" type="text" :value="$settings->slogan_fr"/>
                        <x-admin.forms.text-area name="blog_description_fr" :title="__('forms.description')"  :value="$settings->blog_description_fr"/>
                        <x-admin.forms.text-area name="vision_fr" :title="__('forms.vision')" type="text" :value="$settings->vision_fr"/>
                        <x-admin.forms.text-area name="message_fr" :title="__('forms.message')" type="text" :value="$settings->message_fr"/>
                        <x-admin.forms.text-area name="goals_fr" :title="__('forms.goals')"  :value="$settings->goals_fr"/>
                        <x-admin.forms.text-area name="values_fr" :title="__('forms.values')"  :value="$settings->values_fr"/>


                    </div>

                </div>
                <button class="btn btn-primary w-100">{{__('forms.edit-settings')}}</button>
            </form>
        </div>
    </div>




    <x-admin.editors :fields="['blog_description' => 'ar', 'blog_description_en' => 'en', 'blog_description_fr' => 'fr', 'vision' => 'ar', 'vision_en' => 'en', 'vision_fr' => 'fr', 'message' => 'ar', 'message_en' => 'en', 'message_fr' => 'fr', 'goals' => 'ar', 'goals_en' => 'en', 'goals_fr' => 'fr', 'values' => 'ar', 'values_en' => 'en', 'values_fr' => 'fr']"/>

@endsection
