<?php

namespace App\Support\Payments;

use App\Models\PondPurchase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout, spoken to directly over its REST API.
 *
 * @see https://docs.stripe.com/api/checkout/sessions
 */
class StripeGateway implements PaymentGateway
{
    public const NAME = 'stripe';

    private const API = 'https://api.stripe.com/v1';

    public function __construct(private StripeSettings $settings) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function createCheckout(PondPurchase $purchase, string $returnUrl, string $cancelUrl): CheckoutSession
    {
        $session = $this->send(
            fn (PendingRequest $request): Response => $request
                ->withHeaders(['Idempotency-Key' => "checkout-{$purchase->reference}"])
                ->post(self::API.'/checkout/sessions', [
                    'mode' => 'payment',
                    'success_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                    'client_reference_id' => $purchase->reference,
                    // Prices are in dollars; a buyer abroad may see and pay in their own currency.
                    'adaptive_pricing' => ['enabled' => app(FeeSettings::class)->adaptivePricing() ? 'true' : 'false'],
                    'customer_email' => $purchase->buyer_email,
                    'line_items' => $purchase->samePayment()->map($this->lineItem(...))->all(),
                    'metadata' => ['purchase_reference' => $purchase->reference],
                ]),
        );

        return new CheckoutSession($session['id'], $session['url']);
    }

    /**
     * @return array<string, mixed>
     */
    private function lineItem(PondPurchase $purchase): array
    {
        return [
            'quantity' => 1,
            'price_data' => [
                'currency' => $purchase->currency,
                'unit_amount' => $purchase->amount_cents,
                'product_data' => [
                    'name' => $purchase->recipient_name
                        ? "{$purchase->pond_name} for {$purchase->recipient_name}"
                        : $purchase->pond_name,
                ],
            ],
        ];
    }

    public function fetchStatus(PondPurchase $purchase): CheckoutStatus
    {
        $session = $this->send(
            fn (PendingRequest $request): Response => $request->get(self::API."/checkout/sessions/{$purchase->gateway_session_id}"),
        );

        if ($session['payment_status'] === 'paid') {
            return CheckoutStatus::paid($session['payment_intent'] ?? null);
        }

        return $session['status'] === 'open' ? CheckoutStatus::open() : CheckoutStatus::closed();
    }

    public function cancel(PondPurchase $purchase): void
    {
        $this->send(
            fn (PendingRequest $request): Response => $request->post(self::API."/checkout/sessions/{$purchase->gateway_session_id}/expire"),
        );
    }

    public function refund(PondPurchase $purchase, int $amountCents): void
    {
        $fields = ['payment_intent' => $purchase->gateway_payment_id];

        // Leaving the amount out refunds everything; a smaller amount keeps the platform fee. The amount
        // is in the currency the buyer paid in, so a buyer who paid in euros is refunded the same share in euros.
        // A payment that covered two balls always needs the amount, or refunding one would refund both.
        if ($amountCents < $purchase->amount_cents || $purchase->sharesPayment()) {
            $fields['amount'] = $purchase->toBuyerCents($amountCents);
        }

        $this->send(
            fn (PendingRequest $request): Response => $request
                ->withHeaders(['Idempotency-Key' => "refund-{$purchase->reference}"])
                ->post(self::API.'/refunds', $fields),
        );
    }

    /**
     * The payment's real figures from Stripe: what it received and the processing fee it kept.
     */
    public function fetchChargeSettlement(PondPurchase $purchase): ChargeSettlement
    {
        $intent = $this->send(
            fn (PendingRequest $request): Response => $request->get(
                self::API."/payment_intents/{$purchase->gateway_payment_id}",
                ['expand' => ['latest_charge.balance_transaction']],
            ),
        );

        $charge = $intent['latest_charge'] ?? null;
        $transaction = is_array($charge) ? ($charge['balance_transaction'] ?? null) : null;

        if (! is_array($charge) || ! is_array($transaction)) {
            throw new PaymentGatewayException('Stripe has not finished settling this payment yet.');
        }

        $settlement = new ChargeSettlement(
            chargeId: $charge['id'],
            grossCents: (int) $transaction['amount'],
            processingFeeCents: (int) $transaction['fee'],
            currency: strtolower((string) $transaction['currency']),
            buyerPaidCents: isset($charge['amount']) ? (int) $charge['amount'] : null,
            buyerCurrency: isset($charge['currency']) ? strtolower((string) $charge['currency']) : null,
        );

        return $purchase->sharesPayment() ? $settlement->shareFor($purchase) : $settlement;
    }

    /**
     * Ask Stripe whether a secret key works, and which mode it belongs to.
     *
     * @return array{livemode: bool}
     *
     * @throws PaymentGatewayException
     */
    public function verifyKey(string $secret): array
    {
        try {
            $response = Http::withToken($secret)->timeout(15)->get(self::API.'/balance');
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('Stripe could not be reached to check this key. Please try again.', previous: $exception);
        }

        if ($response->status() === 401) {
            throw new PaymentGatewayException('Stripe rejected this secret key. Check that you copied the whole key.');
        }

        if ($response->failed()) {
            throw new PaymentGatewayException('Stripe could not confirm this key. Please try again.');
        }

        return ['livemode' => (bool) $response->json('livemode')];
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    private function send(callable $call): array
    {
        $secret = (string) $this->settings->secretKey();

        if ($secret === '') {
            throw new PaymentGatewayException('Online payments are not configured yet.');
        }

        try {
            $response = $call(Http::asForm()->withToken($secret)->timeout(20)->retry(2, 200, throw: false));
        } catch (ConnectionException $exception) {
            Log::error('Stripe could not be reached.', ['error' => $exception->getMessage()]);

            throw new PaymentGatewayException('The payment provider could not be reached. Please try again.', previous: $exception);
        }

        if ($response->failed()) {
            Log::error('Stripe rejected a request.', ['status' => $response->status(), 'error' => $response->json('error.message')]);

            throw new PaymentGatewayException('The payment provider declined this request. Please try again.');
        }

        return $response->json();
    }
}
