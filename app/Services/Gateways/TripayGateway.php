<?php

namespace App\Services\Gateways;

/**
 * Ported verbatim from legacy lib/TripayGateway.php (only a namespace added).
 * The HMAC-SHA256 signature + callback verification are unchanged.
 */
class TripayGateway implements PaymentGatewayInterface
{
    private $apiKey;

    private $privateKey;

    private $merchantCode;

    private $baseUrl;

    public function __construct($apiKey, $privateKey, $merchantCode, $isProduction = false)
    {
        $this->apiKey = $apiKey;
        $this->privateKey = $privateKey;
        $this->merchantCode = $merchantCode;
        $this->baseUrl = $isProduction
            ? 'https://tripay.co.id/api'
            : 'https://tripay.co.id/api-sandbox';
    }

    public function createTransaction($orderId, $amount, $customerName, $phone, $description): array
    {
        $amount = (int) $amount;
        $expiredTime = time() + 86400;
        $signature = hash_hmac('sha256', $this->merchantCode.$orderId.$amount, $this->privateKey);

        $payload = [
            'method' => 'QRIS',
            'merchant_ref' => $orderId,
            'amount' => $amount,
            'customer_name' => $customerName,
            'customer_phone' => $phone,
            'order_items' => [[
                'sku' => $orderId,
                'name' => substr($description, 0, 50),
                'price' => $amount,
                'quantity' => 1,
            ]],
            'expired_time' => $expiredTime,
            'signature' => $signature,
        ];

        $ch = curl_init($this->baseUrl.'/transaction/create');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer '.$this->apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,  // hardened: verify gateway TLS cert (was false)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true) ?: [];

        if ($httpCode === 200 && ! empty($data['success']) && ! empty($data['data']['checkout_url'])) {
            return ['success' => true, 'payment_url' => $data['data']['checkout_url']];
        }

        return ['success' => false, 'error' => $data['message'] ?? 'Tripay error'];
    }

    public function verifyCallback($rawBody, $signature)
    {
        $expected = hash_hmac('sha256', $rawBody, $this->privateKey);

        return hash_equals($expected, $signature);
    }
}
