<?php

namespace Tests\Unit;

use App\Services\Gateways\MidtransGateway;
use App\Services\Gateways\TripayGateway;
use App\Services\Gateways\XenditGateway;
use Tests\TestCase;

/**
 * Pure verification-logic tests for the three gateways (no DB, no HTTP).
 * Guards the signature/token checks that gate every "mark paid" — SEC-02 / SEC-06.
 */
class GatewaySignatureTest extends TestCase
{
    public function test_midtrans_accepts_valid_sha512_and_rejects_tampered(): void
    {
        $serverKey = 'SB-Mid-server-KEY-123';
        $orderId = 'SN-ABC123';
        $statusCode = '200';
        $gross = '150000.00';
        $validSig = hash('sha512', $orderId.$statusCode.$gross.$serverKey);

        $gw = new MidtransGateway($serverKey, false);

        $this->assertTrue($gw->verifyNotification([
            'order_id' => $orderId, 'status_code' => $statusCode, 'gross_amount' => $gross,
            'signature_key' => $validSig, 'transaction_status' => 'settlement', 'fraud_status' => 'accept',
        ]));

        $this->assertFalse($gw->verifyNotification([
            'order_id' => $orderId, 'status_code' => $statusCode, 'gross_amount' => $gross,
            'signature_key' => 'forged-signature', 'transaction_status' => 'settlement', 'fraud_status' => 'accept',
        ]), 'a forged signature must be rejected');
    }

    public function test_tripay_hmac_sha256(): void
    {
        $privateKey = 'tripay-private-key';
        $body = '{"merchant_ref":"SN-1","status":"PAID","amount":150000}';
        $validSig = hash_hmac('sha256', $body, $privateKey);

        $gw = new TripayGateway('api', $privateKey, 'MERCHANT', false);

        $this->assertTrue($gw->verifyCallback($body, $validSig));
        $this->assertFalse($gw->verifyCallback($body, 'wrong-signature'));
        $this->assertFalse($gw->verifyCallback($body, ''));
    }

    public function test_xendit_token_is_required_and_must_match(): void
    {
        $gw = new XenditGateway('secret', 'callback-token-xyz');

        $this->assertTrue($gw->verifyCallback('callback-token-xyz'));
        $this->assertFalse($gw->verifyCallback('wrong-token'), 'SEC-02: a wrong token must never authenticate');
        $this->assertFalse($gw->verifyCallback(''), 'an empty token must never authenticate');

        // A blank configured token must never authenticate (even with a blank header).
        $gwNoToken = new XenditGateway('secret', '');
        $this->assertFalse($gwNoToken->verifyCallback(''));
    }
}
