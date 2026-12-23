<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Minimal client for PayPal's classic (NVP) Express Checkout API.
 *
 * Replaces srmklive/paypal 1.x, which does not support Laravel 13. It sends the
 * same requests and uses the same config/paypal.php API credentials.
 */
class PayPalExpressCheckout
{
    private const API_VERSION = 123;

    private array $config;

    private bool $sandbox;

    public function __construct()
    {
        $this->config = config('paypal');
        $this->sandbox = $this->config['mode'] === 'sandbox';
    }

    public function setExpressCheckout(array $data, bool $subscription = false): array
    {
        $payload = [];

        foreach (array_values($data['items']) as $i => $item) {
            $payload['L_PAYMENTREQUEST_0_NAME'.$i] = $item['name'];
            $payload['L_PAYMENTREQUEST_0_AMT'.$i] = $item['price'];
            $payload['L_PAYMENTREQUEST_0_QTY'.$i] = $item['qty'] ?? 1;
        }

        $response = $this->request('SetExpressCheckout', $payload + [
            'PAYMENTREQUEST_0_ITEMAMT' => $data['total'],
            'PAYMENTREQUEST_0_AMT' => $data['total'],
            'PAYMENTREQUEST_0_PAYMENTACTION' => $this->config['payment_action'] ?: 'Sale',
            'PAYMENTREQUEST_0_CURRENCYCODE' => $this->config['currency'],
            'PAYMENTREQUEST_0_DESC' => $data['invoice_description'],
            'PAYMENTREQUEST_0_INVNUM' => $data['invoice_id'],
            'NOSHIPPING' => 1,
            'RETURNURL' => $data['return_url'],
            'CANCELURL' => $data['cancel_url'],
            'LOCALE' => $this->config['locale'] ?: 'en_US',
            'SOLUTIONTYPE' => 'Mark',
            'L_BILLINGTYPE0' => $subscription ? 'RecurringPayments' : $this->config['billing_type'],
            'L_BILLINGAGREEMENTDESCRIPTION0' => $data['invoice_description'],
        ]);

        $response['paypal_link'] = empty($response['TOKEN'])
            ? null
            : $this->gatewayUrl().'/webscr?cmd=_express-checkout&token='.$response['TOKEN'];

        return $response;
    }

    public function getExpressCheckoutDetails(string $token): array
    {
        return $this->request('GetExpressCheckoutDetails', ['TOKEN' => $token]);
    }

    private function request(string $method, array $payload): array
    {
        $credentials = $this->config[$this->sandbox ? 'sandbox' : 'live'];

        $body = Http::asForm()
            ->withOptions(['verify' => (bool) $this->config['validate_ssl']])
            ->post($this->apiUrl(), $payload + [
                'USER' => $credentials['username'],
                'PWD' => $credentials['password'],
                'SIGNATURE' => $credentials['secret'],
                'VERSION' => self::API_VERSION,
                'METHOD' => $method,
            ])
            ->throw()
            ->body();

        parse_str($body, $response);

        return $response;
    }

    private function apiUrl(): string
    {
        return $this->sandbox ? 'https://api-3t.sandbox.paypal.com/nvp' : 'https://api-3t.paypal.com/nvp';
    }

    private function gatewayUrl(): string
    {
        return $this->sandbox ? 'https://www.sandbox.paypal.com' : 'https://www.paypal.com';
    }
}
