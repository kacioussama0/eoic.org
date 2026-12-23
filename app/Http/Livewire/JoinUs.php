<?php

namespace App\Http\Livewire;

use App\Models\Join;
use App\Notifications\NewJoinUsNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Validation\Rules\File;
use Illuminate\Support\Js;
use Livewire\Component;
use Livewire\WithFileUploads;

class JoinUs extends Component
{
    use WithFileUploads;

    public $name;
    public $email;
    public $phone;
    public $cv;
    public $dob;
    public $gender;

    protected $rules = [
        'name' => 'required|min:3|max:50',
        'email' => 'required|email|max:50',
        'phone' => 'required|min:10|max:15',
        'dob' => 'required|date',
        'gender' => 'required',
        'cv' => 'required|max:20480|mimes:pdf,png,jpeg,psd,doc,docx'
    ];


    public function send() {
        $this->validate();


        $path = $this->cv->store('cv','public');


        event(new Registered($user = Join::create([
            'name' => $this->name,
            'email' =>  $this->email,
            'phone' =>  $this->phone,
            'dob' =>  $this->dob,
            'gender' =>  $this->gender,
            'cv' =>  $path,
        ])));

        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->dob = '';
        $this->gender = '';
        $this->cv = '';

        $this->js('Swal.fire('.Js::from([
            'title' => '',
            'text' => __('forms.request-sent'),
            'icon' => 'success',
            'confirmButtonColor' => '#2e3192',
        ]).')');

    }


    public function render()
    {
        return view('livewire.join-us');
    }
}
