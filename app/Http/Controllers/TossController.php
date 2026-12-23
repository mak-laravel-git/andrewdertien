<?php

namespace App\Http\Controllers;

use App\Enums\PondCategory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Toss James a Ball" on the public website. Signed-in members go straight to that person's
 * profile; visitors sign up first and are then sent back to the person they picked. "Toss Us a
 * Farm Ball" works the same way, but opens the Farm Ball instead of a profile.
 */
class TossController extends Controller
{
    public const SESSION_KEY = 'toss_to';

    /** Remembered instead of a username when the visitor came to toss a Farm Ball. No username has a colon. */
    private const FARM_BALL = 'ball:farm';

    public function __invoke(Request $request, string $username): RedirectResponse
    {
        $member = User::query()->discoverable()->where('username', $username)->first();

        if ($request->user()) {
            return $member
                ? redirect()->route('members.show', ['user' => $member->username, 'toss' => 1])
                : redirect()->route('members.index');
        }

        if ($member) {
            $request->session()->put(self::SESSION_KEY, $member->username);
        }

        return redirect()->route('register');
    }

    public function farmBall(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(self::farmBallUrl());
        }

        $request->session()->put(self::SESSION_KEY, self::FARM_BALL);

        return redirect()->route('register');
    }

    /**
     * Where to send a visitor who came to toss a ball and has now signed in, or null if they did not. It is used once.
     */
    public static function pullDestination(Request $request): ?string
    {
        $chosen = $request->session()->pull(self::SESSION_KEY);

        return match (true) {
            $chosen === self::FARM_BALL => self::farmBallUrl(),
            is_string($chosen) && User::query()->discoverable()->where('username', $chosen)->exists() => route('members.show', ['user' => $chosen, 'toss' => 1]),
            default => null,
        };
    }

    private static function farmBallUrl(): string
    {
        return route('member.ponds.index', ['toss' => PondCategory::FARM->value]);
    }
}
