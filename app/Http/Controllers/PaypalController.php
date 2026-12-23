<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use App\Services\PayPalExpressCheckout;


class PaypalController extends Controller
{

    public  function donate(Request $request) {

        $request -> validate([
           'price' => 'required'
        ]);

        $data= [];

        $data['items'] = [
            [
                'name' => Setting::current()->display_name(),
                'price' => $request -> price,
                'description' => 'نْ تُبْدُوا الصَّدَقَاتِ فَنِعِمَّا هِيَ وَإِنْ تُخْفُوهَا وَتُؤْتُوهَا الْفُقَرَاءَ فَهُوَ خَيْرٌ لَكُمْ وَيُكَفِّرُ عَنْكُمْ مِنْ سَيِّئَاتِكُمْ وَاللَّهُ بِمَا تَعْمَلُونَ خَبِيرٌ',
            ]
        ];

        $data['invoice_id'] = 1;
        $data['invoice_description'] = "Order #{$data['invoice_id']} Invoice";
        $data['return_url'] = route('payment.success');
        $data['cancel_url'] = route('payment.cancel');
        $data['total'] = $request -> price;


        $provider = new PayPalExpressCheckout;

        $response = $provider -> setExpressCheckout($data);

        $response  = $provider -> setExpressCheckout($data,true);

        return redirect($response['paypal_link']);
    }

    public function payment() {
        $data= [];


            $data['items'] = [
                [
                    'name' => 'apple',
                    'price' => 100,
                    'description' => 'macbook pro 14',
                    'qty' => 1
                ]
            ];

            $data['invoice_id'] = 1;
            $data['invoice_description'] = "Order #{$data['invoice_id']} Invoice";
            $data['return_url'] = route('payment.success');
            $data['cancel_url'] = route('payment.cancel');
            $data['total'] = 100;


        $provider = new PayPalExpressCheckout;

        $response = $provider -> setExpressCheckout($data);

        $response  = $provider -> setExpressCheckout($data,true);

        return redirect($response['paypal_link']);

    }

    public function cancel() {
        return redirect()->to(localized_url('donate'));
    }

    public function success(Request $request) {
        $provider = new PayPalExpressCheckout;
        $response = $provider -> getExpressCheckoutDetails($request -> token);

        if (in_array(strtoupper($response['ACK']), ['SUCCESS', 'SUCCESSWITHWARNING'])) {
            return view('payment-success');
        }

        dd('please try again later.');

    }


}
