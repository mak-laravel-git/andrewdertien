<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseStatus;
use App\Models\User;
use App\Notifications\BallReceived;
use App\Support\Payments\FarmBall;
use App\Support\Wallet\Wallet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where everyone lands after logging in: admins go to the admin dashboard,
 * everyone else to their own.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, FarmBall $farmBall): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Someone who came to toss a ball to a particular person finishes that first.
        if ($destination = TossController::pullDestination($request)) {
            return redirect()->to($destination);
        }

        $paid = $user->pondPurchases()->where('status', PurchaseStatus::PAID);

        $asks = User::query()
            ->discoverable()
            ->whereKeyNot($user->id)
            ->where(fn ($query) => $query
                ->where(fn ($ask) => $ask->whereNotNull('dreams')->where('dreams', '!=', ''))
                ->orWhere(fn ($ask) => $ask->whereNotNull('treats')->where('treats', '!=', '')));

        return Inertia::render('pond/member/dashboard', [
            'stats' => [
                'collected' => $user->receivedPurchases()->where('status', PurchaseStatus::PAID)->count(),
                'asks' => (clone $asks)->count(),
                'given_cents' => (int) (clone $paid)->sum('amount_cents'),
                'completed_payments' => (clone $paid)->count(),
            ],
            'currency' => config('payments.currency'),
            // Balls tossed to the member that they have not looked at yet.
            'newBalls' => $user->unreadNotifications()->where('type', BallReceived::class)->count(),
            // What the member has earned and can withdraw.
            'wallet' => app(Wallet::class)->summary($user),
            'asks' => $asks->inRandomOrder()->limit(3)->get()->map->toRecipient(),
            'balls' => $farmBall->ballsFor($user)->get()->map->toCard(),
            'farmBall' => $farmBall->forToss($user),
        ]);
    }
}
