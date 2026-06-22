<?php

namespace App\Services\Gateways;

/**
 * Ported verbatim from legacy lib/MidtransGateway.php (only a namespace added).
 * Unqualified calls (curl_*, json_*, hash, hash_equals, base64_encode) fall back
 * to the global namespace, so behaviour — including the SHA512 signature check —
 * is identical to the original.
 */
class MidtransGateway implements PaymentGatewayInterface
{
    private $serverKey;

    private $isProduction;

    public function __construct($serverKey, $isProduction = false)
    {
        $this->serverKey = $serverKey;
        $this->isProduction = (bool) $isProduction;
    }

    private function snapUrl()
    {
        return $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function createTransaction($orderId, $amount, $customerName, $phone, $description): array
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $amount,
            ],
            'customer_details' => [
                'first_name' => $customerName,
                'phone' => $phone,
            ],
            'item_details' => [[
                'id' => $orderId,
                'price' => (int) $amount,
                'quantity' => 1,
                'name' => substr($description, 0, 50),
            ]],
            'expiry' => ['unit' => 'hours', 'duration' => 24],
        ];

        $ch = curl_init($this->snapUrl());
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic '.base64_encode($this->serverKey.':'),
                'Content-Type: application/json',
                'Accept: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,  // hardened: verify gateway TLS cert (was false)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true) ?: [];

        if ($httpCode === 201 && ! empty($data['redirect_url'])) {
            return ['success' => true, 'payment_url' => $data['redirect_url']];
        }

        $errMsg = ! empty($data['error_messages']) ? implode(', ', $data['error_messages']) : 'Midtrans error';

        return ['success' => false, 'error' => $errMsg];
    }

    public function verifyNotification(array $payload)
    {
        $orderId = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $sigKey = $payload['signature_key'] ?? '';

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);
        if (! hash_equals($expected, $sigKey)) {
            return false;
        }

        $txStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';

        return ($txStatus === 'capture' && $fraudStatus === 'accept')
            || $txStatus === 'settlement';
    }
}
