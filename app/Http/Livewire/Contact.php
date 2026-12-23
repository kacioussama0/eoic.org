<?php

namespace App\Http\Livewire;

use App\Models\Message;
use App\Notifications\NewJoinUsNotification;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Js;
use Livewire\Component;

class Contact extends Component
{
    public $name;
    public $email;
    public $subject;
    public $message;

    protected $rules = [
        'name' => 'required|min:3|max:50',
        'email' => 'required|email|max:50',
        'subject' => 'required|min:5|max:50',
        'message' => 'required|min:15|max:100'
    ];


    public function send() {
        $this->validate();

        event(new Registered($user =  Message::create([
            'name' => $this->name,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
        ])));

        $this->name = '';
        $this->email = '';
        $this->subject = '';
        $this->message = '';

        $this->js('Swal.fire('.Js::from([
            'title' => '',
            'text' => __('forms.msg-sent'),
            'icon' => 'success',
            'confirmButtonColor' => '#2e3192',
        ]).')');

    }


    public function render()
    {
        return view('livewire.contact');
    }
}
