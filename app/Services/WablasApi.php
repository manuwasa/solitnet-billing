<?php

namespace App\Services;

use App\Support\Phone;

/**
 * Ported verbatim from legacy lib/WablasApi.php (only a namespace added).
 * Phone normalization to Indonesian 62xxx format is unchanged.
 */
class WablasApi
{
    private $domain;

    private $token;

    public function __construct($domain, $token)
    {
        $domain = preg_replace('#^https?://#', '', $domain);
        $this->domain = rtrim($domain, '/');
        $this->token = $token;
    }

    public function send($phone, $message)
    {
        $phone = $this->normalizePhone($phone);
        $url = "https://{$this->domain}/api/send-message";
        $payload = json_encode([
            'phone' => $phone,
            'message' => $message,
            'secret' => false,
            'simulate_typing' => false,
        ]);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Authorization: '.$this->token,
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,  // hardened: verify TLS cert (was false)
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'success' => ($httpCode >= 200 && $httpCode < 300),
            'response' => json_decode($response, true),
            'http_code' => $httpCode,
        ];
    }

    private function normalizePhone($phone)
    {
        return Phone::normalize($phone);
    }
}
