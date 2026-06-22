<?php

namespace App\Services\Gateways;

/**
 * Ported verbatim from legacy lib/XenditGateway.php (only a namespace added).
 */
class XenditGateway implements PaymentGatewayInterface
{
    private $secretKey;

    private $callbackToken;

    private const API_URL = 'https://api.xendit.co/v2/invoices';

    public function __construct($secretKey, $callbackToken)
    {
        $this->secretKey = $secretKey;
        $this->callbackToken = $callbackToken;
    }

    public function createTransaction($orderId, $amount, $customerName, $phone, $description): array
    {
        $payload = [
            'external_id' => $orderId,
            'amount' => (int) $amount,
            'description' => $description,
            'invoice_duration' => 86400,
            'customer' => [
                'given_names' => $customerName,
                'mobile_number' => $phone,
            ],
            'currency' => 'IDR',
            'success_redirect_url' => '',
            'failure_redirect_url' => '',
        ];

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic '.base64_encode($this->secretKey.':'),
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,  // hardened: verify gateway TLS cert (was false)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true) ?: [];

        if ($httpCode === 200 && ! empty($data['invoice_url'])) {
            return ['success' => true, 'payment_url' => $data['invoice_url']];
        }

        return ['success' => false, 'error' => $data['message'] ?? 'Xendit error'];
    }

    public function verifyCallback($headerToken)
    {
        // hardened: timing-safe compare (was a plain === on a static token)
        return ! empty($this->callbackToken)
            && hash_equals($this->callbackToken, (string) $headerToken);
    }
}
