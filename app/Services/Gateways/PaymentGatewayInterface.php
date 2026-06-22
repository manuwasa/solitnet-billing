<?php

declare(strict_types=1);

namespace App\Services\Gateways;

/**
 * Contract shared by the payment gateways for creating a checkout transaction.
 * (Verification differs per gateway — Midtrans signature vs Xendit callback-token vs
 * Tripay HMAC — so it is intentionally not part of this interface.)
 */
interface PaymentGatewayInterface
{
    /**
     * @return array{success: bool, payment_url?: string, error?: string}
     */
    public function createTransaction($orderId, $amount, $customerName, $phone, $description): array;
}
