<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\StoreCheckoutRequest;
use App\Models\Pond;
use App\Models\PondPurchase;
use App\Models\User;
use App\Support\Payments\PaymentGatewayException;
use App\Support\Payments\PaymentGatewayManager;
use App\Support\Payments\PondCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class CheckoutController extends Controller
{
    /**
     * Send the member to the provider's checkout page to toss this ball.
     */
    public function store(StoreCheckoutRequest $request, Pond $pond, PondCheckout $checkout): Response
    {
        abort_unless($pond->canBeTossed(), 404);

        $recipient = $request->filled('recipient_id') ? User::find($request->integer('recipient_id')) : null;

        try {
            return Inertia::location($checkout->start($request->user(), $pond, $request->amountCents(), $recipient, $request->farmBallCents()));
        } catch (PaymentGatewayException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return redirect()->route('member.ponds.index');
        }
    }

    /**
     * The provider sends the buyer back here after paying. The URL proves nothing,
     * so the provider is asked what actually happened.
     */
    public function returned(Request $request, PondPurchase $purchase, PondCheckout $checkout, PaymentGatewayManager $gateways): RedirectResponse
    {
        $this->authorizeBuyer($request, $purchase);

        $purchase = $purchase->lead();

        try {
            $status = $gateways->for($purchase->gateway)->fetchStatus($purchase);

            if ($status->isPaid) {
                $checkout->markPaid($purchase, $status->paymentId);
            }
        } catch (PaymentGatewayException) {
            // The webhook will still record the payment; the member sees it as pending for now.
        }

        if ($purchase->refresh()->isPaid()) {
            $message = $purchase->recipient_name
                ? "Payment received. Your {$purchase->pond_name} is on its way to {$purchase->recipient_name}!"
                : "Payment received. Your {$purchase->pond_name} has been tossed into the Pond!";

            if ($purchase->addOn) {
                $message .= ' Thank you for the Farm Ball too!';
            }

            Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

            return redirect()->route('member.ponds.owned');
        }

        Inertia::flash('toast', ['type' => 'info', 'message' => 'We are still confirming your payment. It will appear here shortly.']);

        return redirect()->route('member.payments.index');
    }

    /**
     * The buyer backed out of the provider's checkout page.
     */
    public function cancelled(Request $request, PondPurchase $purchase, PondCheckout $checkout): RedirectResponse
    {
        $this->authorizeBuyer($request, $purchase);

        if ($purchase->isPending()) {
            try {
                $checkout->closeOrSettle($purchase);
            } catch (PaymentGatewayException) {
                // The session expires by itself and the webhook records it.
            }
        }

        Inertia::flash('toast', ['type' => 'info', 'message' => 'Checkout cancelled. You have not been charged.']);

        return redirect()->route('member.ponds.index');
    }

    private function authorizeBuyer(Request $request, PondPurchase $purchase): void
    {
        abort_unless($purchase->user_id === $request->user()->id, 403);
    }
}
