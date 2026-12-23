<?php

namespace App\Http\Controllers\Member;

use App\Enums\PondCategory;
use App\Enums\PurchaseStatus;
use App\Http\Controllers\Controller;
use App\Models\PondPurchase;
use App\Models\User;
use App\Notifications\BallReceived;
use App\Support\Payments\FarmBall;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Balls: browsing the ball types, and what a member has tossed and collected.
 */
class PondController extends Controller
{
    /**
     * Every published ball a member can choose, including ones hidden from the public site.
     * Passing ?to=username starts a toss for that member, and ?toss=farm opens the Farm Ball.
     */
    public function index(Request $request, FarmBall $farmBall): Response
    {
        $category = PondCategory::tryFrom((string) $request->query('category'));

        $recipient = User::query()
            ->discoverable()
            ->whereKeyNot($request->user()->id)
            ->where('username', (string) $request->query('to'))
            ->first();

        $offer = $farmBall->forToss($request->user());
        $wantsFarmBall = $request->query('toss') === PondCategory::FARM->value;

        if ($wantsFarmBall && ! $offer) {
            Inertia::flash('toast', ['type' => 'info', 'message' => 'The Farm Ball cannot be tossed right now.']);
        }

        return Inertia::render('pond/member/ponds', [
            'ponds' => $farmBall->ballsFor($request->user())
                ->when($category, fn ($query) => $query->where('category', $category))
                ->get()
                ->map->toCard(),
            'farmBall' => $offer,
            'openBallId' => $wantsFarmBall ? ($offer['ball']['id'] ?? null) : null,
            'recipient' => $recipient?->toRecipient(),
            'members' => User::query()
                ->discoverable()
                ->whereKeyNot($request->user()->id)
                ->orderBy('name')
                ->limit(500)
                ->get()
                ->map->toRecipient(),
            'categories' => collect(PondCategory::offered())
                ->map(fn (PondCategory $option): array => ['value' => $option->value, 'label' => $option->label()]),
            'filters' => ['category' => $category?->value ?? ''],
        ]);
    }

    /**
     * My Balls: the balls this member has tossed, and the ones other members tossed to them.
     */
    public function owned(Request $request): Response
    {
        $user = $request->user();

        // Seeing the balls is how a member takes in the news that someone tossed them one.
        $user->unreadNotifications()->where('type', BallReceived::class)->update(['read_at' => now()]);

        return Inertia::render('pond/member/my-ponds', [
            'tossed' => $user->pondPurchases()
                ->with(['pond', 'recipient'])
                ->where('status', PurchaseStatus::PAID)
                ->latest('paid_at')
                ->get()
                ->map(fn (PondPurchase $purchase): array => [
                    ...$purchase->toHistoryRow(),
                    'pond' => $purchase->pond->toCard(),
                ]),
            'collected' => $user->receivedPurchases()
                ->with(['pond', 'recipient'])
                ->where('status', PurchaseStatus::PAID)
                ->latest('paid_at')
                ->get()
                ->map(fn (PondPurchase $purchase): array => [
                    // The giver's email stays private from the member who receives the ball.
                    ...Arr::except($purchase->toHistoryRow(), ['buyer_email']),
                    'pond' => $purchase->pond->toCard(),
                ]),
        ]);
    }
}
