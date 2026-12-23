<?php

namespace App\Support\Payments;

use App\Models\PondPurchase;

/**
 * What the payment provider says a payment came to once it settled: the money it received,
 * the processing fee it kept, and which charge to send the member's share from.
 */
final readonly class ChargeSettlement
{
    public function __construct(
        public string $chargeId,
        public int $grossCents,
        public int $processingFeeCents,
        public string $currency,
        /** What the buyer actually paid, which differs from the amount received when they paid in their own currency. */
        public ?int $buyerPaidCents = null,
        public ?string $buyerCurrency = null,
    ) {}

    /**
     * One purchase's part of a payment that covered two. The added ball takes whatever is left after
     * the first one's share is rounded, so the two parts always add back up to the whole.
     */
    public function shareFor(PondPurchase $purchase): self
    {
        $leadShare = $purchase->lead()->amount_cents / $purchase->paymentTotalCents();

        $part = function (?int $cents) use ($purchase, $leadShare): ?int {
            if ($cents === null) {
                return null;
            }

            $leadCents = (int) round($cents * $leadShare);

            return $purchase->isAddOn() ? $cents - $leadCents : $leadCents;
        };

        return new self(
            chargeId: $this->chargeId,
            grossCents: $part($this->grossCents),
            processingFeeCents: $part($this->processingFeeCents),
            currency: $this->currency,
            buyerPaidCents: $part($this->buyerPaidCents),
            buyerCurrency: $this->buyerCurrency,
        );
    }
}
