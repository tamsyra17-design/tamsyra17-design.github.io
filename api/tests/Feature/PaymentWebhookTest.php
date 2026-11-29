<?php

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

const WEBHOOK_SECRET = 'test-webhook-secret';

beforeEach(function () {
    config(['payments.gateways.test.webhook_secret' => WEBHOOK_SECRET]);
});

/** Sends a webhook the way the gateway would: JSON body plus its HMAC. */
function sendWebhook(array $payload, ?string $signature = null)
{
    $signature ??= hash_hmac('sha256', json_encode($payload), WEBHOOK_SECRET);

    return test()->postJson('/api/v1/payments/webhook/test', $payload, ['X-Signature' => $signature]);
}

function pendingPayment(string $ref = 'TX-1'): Payment
{
    $order = Order::factory()->create(['payment_status' => 'pending']);

    return Payment::factory()->create([
        'payable_type' => $order::class, 'payable_id' => $order->id,
        'gateway' => 'test', 'transaction_ref' => $ref, 'status' => 'pending',
    ]);
}

it('does not double-process a duplicate webhook', function () {
    $payment = pendingPayment();

    $payload = ['transaction_ref' => 'TX-1', 'status' => 'paid'];
    sendWebhook($payload)->assertOk();
    sendWebhook($payload)->assertOk();

    expect($payment->fresh()->status)->toBe('paid');
    expect(Payment::where('transaction_ref', 'TX-1')->count())->toBe(1);
    expect($payment->payable->fresh()->payment_status)->toBe('paid');
});

it('returns 404 for an unknown transaction ref', function () {
    sendWebhook(['transaction_ref' => 'NOPE', 'status' => 'paid'])->assertNotFound();
});

it('rejects an unsigned or wrongly signed webhook', function () {
    $payment = pendingPayment();
    $payload = ['transaction_ref' => 'TX-1', 'status' => 'paid'];

    $this->postJson('/api/v1/payments/webhook/test', $payload)->assertUnauthorized();
    sendWebhook($payload, hash_hmac('sha256', json_encode($payload), 'guessed'))->assertUnauthorized();

    expect($payment->fresh()->status)->toBe('pending');
    expect($payment->payable->fresh()->payment_status)->toBe('pending');
});

it('rejects every webhook for a gateway without a secret', function () {
    config(['payments.gateways.test.webhook_secret' => null]);
    $payment = pendingPayment();

    sendWebhook(['transaction_ref' => 'TX-1', 'status' => 'paid'])->assertUnauthorized();

    expect($payment->fresh()->status)->toBe('pending');
});
