<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Data\GatewayStatus;
use App\Modules\Billing\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

final class EpsGateway implements PaymentGateway
{
    private const int WEB = 1;

    public function enabled(): bool
    {
        foreach (['url', 'username', 'password', 'hash_key', 'merchant_id', 'store_id'] as $key) {
            if ($this->setting($key) === '') {
                return false;
            }
        }

        return true;
    }

    public function start(string $reference, float $amount, string $product, array $customer, string $returnUrl): string
    {
        $data = $this->send(fn (): array => $this->authorized($reference)->post('EPSEngine/InitializeEPS', [
            'merchantId' => $this->setting('merchant_id'),
            'storeId' => $this->setting('store_id'),
            'CustomerOrderId' => 'DOCORA-'.$reference,
            'merchantTransactionId' => $reference,
            'transactionTypeId' => self::WEB,
            'totalAmount' => $amount,
            'successUrl' => $returnUrl,
            'failUrl' => $returnUrl,
            'cancelUrl' => $returnUrl,
            'customerName' => $customer['name'],
            'customerEmail' => $customer['email'],
            'customerAddress' => $customer['address'],
            'customerCity' => $customer['city'],
            'customerState' => $customer['city'],
            'customerPostcode' => '1000',
            'customerCountry' => 'BD',
            'customerPhone' => $customer['phone'],
            'productName' => $product,
        ])->throw()->json() ?? []);

        $url = (string) ($data['RedirectURL'] ?? '');

        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || ! str_ends_with('.'.parse_url($url, PHP_URL_HOST), '.eps.com.bd')) {
            throw new PaymentGatewayException('EPS did not open the payment: '.($data['ErrorMessage'] ?? 'no payment page returned'));
        }

        return $url;
    }

    public function status(string $reference): GatewayStatus
    {
        $data = $this->send(fn (): array => $this->authorized($reference)
            ->get('EPSEngine/CheckMerchantTransactionStatus', ['merchantTransactionId' => $reference])
            ->throw()
            ->json() ?? []);

        if (($data['MerchantTransactionId'] ?? null) !== $reference) {
            throw new PaymentGatewayException('EPS did not return the payment that was asked for: '.($data['ErrorMessage'] ?? 'no details'));
        }

        $status = (string) ($data['Status'] ?? '');

        return new GatewayStatus(
            paid: strcasecmp($status, 'Success') === 0,
            status: $status,
            amount: is_numeric($data['TotalAmount'] ?? null) ? (float) $data['TotalAmount'] : null,
            // The guide spells this key EpsTransactionId, the API answers with EPSTransactionId.
            gatewayReference: $data['EPSTransactionId'] ?? $data['EpsTransactionId'] ?? null,
        );
    }

    private function authorized(string $reference): PendingRequest
    {
        $username = $this->setting('username');
        $response = $this->request($username)->post('Auth/GetToken', ['userName' => $username, 'password' => $this->setting('password')])->throw();
        $token = $response->json('token');

        if (! is_string($token) || $token === '') {
            throw new PaymentGatewayException('EPS refused the login: '.($response->json('errorMessage') ?? 'no token returned'));
        }

        return $this->request($reference)->withToken($token);
    }

    /** Every EPS call is signed with the one value that identifies it. */
    private function request(string $signed): PendingRequest
    {
        return Http::baseUrl(rtrim($this->setting('url'), '/'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->withHeaders(['x-hash' => base64_encode(hash_hmac('sha512', $signed, $this->setting('hash_key'), true))]);
    }

    /**
     * @param  callable(): array<string, mixed>  $call
     * @return array<string, mixed>
     */
    private function send(callable $call): array
    {
        try {
            return $call();
        } catch (RequestException $exception) {
            throw new PaymentGatewayException("EPS answered with an error ({$exception->response->status()}): ".mb_substr($exception->response->body(), 0, 1000), previous: $exception);
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('EPS could not be reached: '.$exception->getMessage(), previous: $exception);
        }
    }

    private function setting(string $key): string
    {
        return trim((string) config("billing.eps.{$key}"));
    }
}
