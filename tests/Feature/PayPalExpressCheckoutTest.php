<?php

namespace Tests\Feature;

use App\Services\PayPalExpressCheckout;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PayPalExpressCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paypal.mode' => 'sandbox',
            'paypal.currency' => 'EUR',
            'paypal.sandbox.username' => 'u',
            'paypal.sandbox.password' => 'p',
            'paypal.sandbox.secret' => 's',
        ]);

        Http::preventStrayRequests();
        Http::fake(['https://api-3t.sandbox.paypal.com/nvp' => Http::response('ACK=Success&TOKEN=EC-1')]);
    }

    public function test_it_starts_a_checkout()
    {
        $response = (new PayPalExpressCheckout)->setExpressCheckout([
            'items' => [['name' => 'N', 'price' => '25']],
            'invoice_id' => 1,
            'invoice_description' => 'Order #1 Invoice',
            'return_url' => 'http://r',
            'cancel_url' => 'http://c',
            'total' => '25',
        ], true);

        $this->assertSame('https://www.sandbox.paypal.com/webscr?cmd=_express-checkout&token=EC-1', $response['paypal_link']);

        Http::assertSent(fn ($request) => $request['METHOD'] === 'SetExpressCheckout'
            && $request['PAYMENTREQUEST_0_AMT'] === '25'
            && $request['PAYMENTREQUEST_0_CURRENCYCODE'] === 'EUR'
            && $request['L_BILLINGTYPE0'] === 'RecurringPayments'
            && $request['SIGNATURE'] === 's');
    }

    public function test_it_fetches_checkout_details()
    {
        $this->assertSame('Success', (new PayPalExpressCheckout)->getExpressCheckoutDetails('tok')['ACK']);

        Http::assertSent(fn ($request) => $request['METHOD'] === 'GetExpressCheckoutDetails' && $request['TOKEN'] === 'tok');
    }
}
