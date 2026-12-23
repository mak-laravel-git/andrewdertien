<?php

namespace App\Support\Payments;

use App\Enums\PondCategory;
use App\Models\Pond;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Farm Ball, which helps the founders of the Pond move to the country. Wherever it is tossed
 * from, it always goes to the one member an admin chose, never to the member being tossed another
 * ball. Until an admin has chosen someone it cannot be tossed at all.
 */
class FarmBall
{
    public function __construct(private FeeSettings $settings) {}

    /**
     * The member every Farm Ball goes to.
     */
    public function recipient(): ?User
    {
        $id = $this->settings->farmBallRecipientId();
        $recipient = $id ? User::query()->find($id) : null;

        return $recipient?->canBeTossedABall() ? $recipient : null;
    }

    /**
     * The Farm Ball itself, unless an admin has unpublished it.
     */
    public function ball(): ?Pond
    {
        return Pond::query()->published()->where('category', PondCategory::FARM)->ordered()->first();
    }

    /**
     * Whether this member can toss a Farm Ball: it is set up, and they would not be tossing it to themselves.
     */
    public function isAvailableTo(User $buyer): bool
    {
        $recipient = $this->recipient();

        return $recipient !== null && ! $recipient->is($buyer) && $this->ball() !== null;
    }

    /**
     * Who gets the Farm Ball this member is tossing.
     *
     * @throws PaymentGatewayException
     */
    public function recipientFor(User $buyer): User
    {
        $recipient = $this->recipient();

        if ($recipient === null) {
            throw new PaymentGatewayException('The Farm Ball cannot be tossed right now.');
        }

        if ($recipient->is($buyer)) {
            throw new PaymentGatewayException('Farm Balls come to you, so you cannot toss one yourself.');
        }

        return $recipient;
    }

    /**
     * Every ball this member can choose from, leaving out the Farm Ball when they cannot toss it.
     *
     * @return Builder<Pond>
     */
    public function ballsFor(User $buyer): Builder
    {
        return Pond::query()
            ->published()
            ->when(! $this->isAvailableTo($buyer), fn (Builder $query) => $query->where('category', '!=', PondCategory::FARM))
            ->ordered();
    }

    /**
     * What the toss screen needs to offer a Farm Ball alongside any other ball, or null not to offer it.
     *
     * @return array{ball: array<string, mixed>, recipient_name: string, fee_free: bool}|null
     */
    public function forToss(User $buyer): ?array
    {
        if (! $this->isAvailableTo($buyer)) {
            return null;
        }

        return [
            'ball' => $this->ball()->toCard(),
            'recipient_name' => $this->recipient()->name,
            'fee_free' => $this->settings->farmBallIsFeeFree(),
        ];
    }
}
