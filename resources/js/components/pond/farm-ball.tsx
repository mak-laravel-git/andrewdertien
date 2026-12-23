import { usePage } from '@inertiajs/react';
import { ArrowRight, CreditCard } from 'lucide-react';
import { useState } from 'react';
import { formatMoney } from '@/components/pond/commerce';
import type { PondCard } from '@/components/pond/commerce';
import { Modal } from '@/components/pond/ui';

/** The Farm Ball as the server offers it to this member. It always goes to the same person. */
export type FarmBallOffer = {
    ball: PondCard;
    recipient_name: string;
    fee_free: boolean;
};

/** The Farm Ball offer on this page, or null when this member cannot toss one. */
export function useFarmBall(): FarmBallOffer | null {
    const { farmBall } = usePage().props as { farmBall?: FarmBallOffer | null };

    return farmBall ?? null;
}

const farmAmounts = [
    { icon: '🐣', name: 'The Chick', cents: 100 },
    { icon: '🐓', name: 'The Rooster', cents: 500 },
    { icon: '🚜', name: 'The Tractor', cents: 1000 },
];

const MINIMUM_CENTS = 100;

/** A typed dollar amount as whole cents, or null when it is not an amount that can be tossed. */
function toCents(amount: string, minimumCents: number): number | null {
    const cents = Math.round(Number(amount) * 100);

    return amount !== '' && Number.isFinite(cents) && cents >= minimumCents
        ? cents
        : null;
}

/** The Chick, the Rooster, the Tractor, or the Big Harvest. Nothing is chosen until the giver chooses. */
export function FarmAmountPicker({
    amount,
    onChange,
    minimumCents = MINIMUM_CENTS,
}: {
    amount: string;
    onChange: (amount: string) => void;
    minimumCents?: number;
}) {
    const [isHarvest, setIsHarvest] = useState(false);

    return (
        <>
            <div
                className="fb-amounts"
                role="radiogroup"
                aria-label="Choose a Farm Ball amount"
            >
                {farmAmounts
                    .filter(({ cents }) => cents >= minimumCents)
                    .map(({ icon, name, cents }) => {
                        const isSelected =
                            !isHarvest && Number(amount) === cents / 100;

                        return (
                            <button
                                type="button"
                                key={name}
                                role="radio"
                                aria-checked={isSelected}
                                className={`tb-amount fb-amount ${isSelected ? 'selected' : ''}`}
                                onClick={() => {
                                    setIsHarvest(false);
                                    onChange(String(cents / 100));
                                }}
                            >
                                <span className="fb-icon" aria-hidden="true">
                                    {icon}
                                </span>
                                <span className="fb-name">{name}</span>
                                <strong>${cents / 100}</strong>
                            </button>
                        );
                    })}
                <button
                    type="button"
                    role="radio"
                    aria-checked={isHarvest}
                    className={`tb-amount fb-amount ${isHarvest ? 'selected' : ''}`}
                    onClick={() => {
                        setIsHarvest(true);
                        onChange('');
                    }}
                >
                    <span className="fb-icon" aria-hidden="true">
                        🌾
                    </span>
                    <span className="fb-name">The Big Harvest</span>
                    <strong>You choose</strong>
                </button>
            </div>
            {isHarvest && (
                <label className="tb-other">
                    <span>$</span>
                    <input
                        type="number"
                        inputMode="decimal"
                        min={minimumCents / 100}
                        step="0.01"
                        autoFocus
                        value={amount}
                        onChange={(event) => onChange(event.target.value)}
                        placeholder={`Any amount from ${minimumCents / 100}`}
                        aria-label="Farm Ball amount in dollars"
                    />
                </label>
            )}
        </>
    );
}

/**
 * The optional Farm Ball offered before paying for any other ball. Nothing is preselected, skipping
 * takes one click, and the total always shows exactly what will be charged.
 */
export function OneMoreToss({
    offer,
    tossLabel,
    tossCents,
    error,
    isRedirecting,
    onToss,
    onBack,
    onClose,
}: {
    offer: FarmBallOffer;
    /** The ball already chosen, such as "Dream Ball for Jamie". */
    tossLabel: string;
    tossCents: number;
    error: string | null;
    isRedirecting: boolean;
    /** Go on to payment, with a Farm Ball of this many dollars or without one. */
    onToss: (farmBallAmount: number | null) => void;
    onBack: () => void;
    onClose: () => void;
}) {
    const [amount, setAmount] = useState('');
    const farmCents = toCents(amount, MINIMUM_CENTS);
    const money = (cents: number) => formatMoney(cents, offer.ball.currency);

    return (
        <Modal title="🐓 One More Toss?" onClose={onClose}>
            <div className="fb-intro">
                <img src={offer.ball.image_url} alt="" />
                <div>
                    <p>
                        Help the founders of the Pond trade the city for the
                        country.
                    </p>
                    <p className="fb-players">
                        Father. Son. Peter. Three players. One dream.
                    </p>
                </div>
            </div>

            <FarmAmountPicker amount={amount} onChange={setAmount} />

            <dl className="fb-total" data-test="toss-total" aria-live="polite">
                <div>
                    <dt>{tossLabel}</dt>
                    <dd>{money(tossCents)}</dd>
                </div>
                {farmCents !== null && (
                    <div>
                        <dt>Farm Ball for {offer.recipient_name}</dt>
                        <dd>{money(farmCents)}</dd>
                    </div>
                )}
                <div className="fb-total-sum">
                    <dt>Total</dt>
                    <dd>{money(tossCents + (farmCents ?? 0))}</dd>
                </div>
            </dl>

            {(error || (amount !== '' && farmCents === null)) && (
                <p className="tb-error" role="alert">
                    {error ?? 'A Farm Ball can be any amount from $1.'}
                </p>
            )}

            <button
                type="button"
                className="pond-btn pond-btn-primary pond-wide"
                onClick={() => onToss(farmCents! / 100)}
                disabled={isRedirecting || farmCents === null}
                data-test="add-farm-ball"
            >
                {isRedirecting ? (
                    <>
                        <CreditCard size={17} /> Opening secure checkout...
                    </>
                ) : (
                    <>
                        Toss Us a Farm Ball <ArrowRight size={16} />
                    </>
                )}
            </button>
            <button
                type="button"
                className="pond-btn pond-btn-outline-dark pond-wide fb-skip"
                onClick={() => onToss(null)}
                disabled={isRedirecting}
                data-test="skip-farm-ball"
            >
                Maybe next time
            </button>
            <button
                type="button"
                className="pond-text-btn fb-back"
                onClick={onBack}
                disabled={isRedirecting}
            >
                Change my ball
            </button>
        </Modal>
    );
}
