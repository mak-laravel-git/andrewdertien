<?php

use App\Enums\PayoutStatus;
use App\Enums\PondCategory;
use App\Enums\PurchaseStatus;
use App\Enums\RoleEnum;
use App\Models\PaymentSetting;
use App\Models\Pond;
use App\Models\PondPurchase;
use App\Models\User;
use Database\Seeders\PondSeeder;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config([
        'payments.driver' => 'sandbox',
        'payments.currency' => 'usd',
        'services.stripe.secret' => 'sk_test_fake',
        'services.stripe.webhook_secret' => 'whsec_farm',
    ]);

    Http::preventStrayRequests();

    $this->giver = User::factory()->create();
    $this->giver->assignRole(RoleEnum::USER->value);

    $this->friend = User::factory()->adult()->create(['name' => 'Jamie Pond', 'username' => 'jamie']);
    $this->friend->assignRole(RoleEnum::USER->value);

    $this->andrew = User::factory()->adult()->create(['name' => 'Andrew Farmer', 'username' => 'andrew']);
    $this->andrew->assignRole(RoleEnum::USER->value);

    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::ADMIN->value);

    $this->ball = Pond::factory()->create(['name' => 'Dream Ball', 'category' => PondCategory::DREAMS, 'price_cents' => 2000]);
    $this->farmBall = Pond::factory()->farmBall()->create();

    PaymentSetting::current()->update(['farm_ball_recipient_id' => $this->andrew->id]);
});

function tossWithFarmBall(int $farmDollars = 5): PondPurchase
{
    test()->actingAs(test()->giver)
        ->post(route('member.checkout.store', test()->ball->slug), [
            'amount' => 20,
            'recipient_id' => test()->friend->id,
            'farm_ball_amount' => $farmDollars,
        ])
        ->assertRedirect();

    return PondPurchase::query()->whereNull('bundled_with_id')->sole();
}

/**
 * @param  array<string, mixed>  $event
 */
function postFarmWebhook(array $event): void
{
    $payload = json_encode($event);
    $time = time();

    test()->call('POST', route('webhooks.stripe'), [], [], [], [
        'HTTP_STRIPE_SIGNATURE' => "t={$time},v1=".hash_hmac('sha256', "{$time}.{$payload}", 'whsec_farm'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertNoContent();
}

/** A paid Stripe toss of $20 for Jamie with a $5 Farm Ball added, settled by Stripe for a $1.03 fee. */
function paidStripeBundle(array $transaction = [], array $charge = []): PondPurchase
{
    config(['payments.driver' => 'stripe']);

    Http::fake([
        'api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_farm', 'url' => 'https://checkout.stripe.com/c/pay/cs_farm']),
        'api.stripe.com/v1/payment_intents/pi_farm*' => Http::response(['latest_charge' => [
            'id' => 'ch_farm', 'amount' => 2500, 'currency' => 'usd', ...$charge,
            'balance_transaction' => ['amount' => 2500, 'fee' => 103, 'currency' => 'usd', ...$transaction],
        ]]),
        'api.stripe.com/v1/refunds' => Http::response(['id' => 're_1', 'status' => 'succeeded']),
    ]);

    $lead = tossWithFarmBall();

    postFarmWebhook(['type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_farm', 'payment_status' => 'paid', 'payment_intent' => 'pi_farm']]]);

    return $lead->refresh();
}

test('a Farm Ball always goes to the chosen member, whoever was asked for', function () {
    $this->actingAs($this->giver)
        ->post(route('member.checkout.store', $this->farmBall->slug), ['amount' => 1, 'recipient_id' => $this->friend->id])
        ->assertRedirect();

    expect(PondPurchase::sole())
        ->recipient_id->toBe($this->andrew->id)
        ->recipient_name->toBe('Andrew Farmer')
        ->amount_cents->toBe(100)
        ->fee_cents->toBe(0);
});

test('an admin can have Farm Balls carry the platform fee', function () {
    PaymentSetting::current()->update(['farm_ball_fee_free' => false]);

    $this->actingAs($this->giver)->post(route('member.checkout.store', $this->farmBall->slug), ['amount' => 10])->assertRedirect();

    expect(PondPurchase::sole()->fee_cents)->toBe(100);
});

test('a Farm Ball cannot be tossed until someone is chosen to receive it, or by that person', function () {
    $this->actingAs($this->andrew)->post(route('member.checkout.store', $this->farmBall->slug), ['amount' => 5])
        ->assertRedirect(route('member.ponds.index'))
        ->assertInertiaFlash('toast.type', 'error');

    PaymentSetting::current()->update(['farm_ball_recipient_id' => null]);

    $this->actingAs($this->giver)->post(route('member.checkout.store', $this->farmBall->slug), ['amount' => 5])
        ->assertRedirect(route('member.ponds.index'))
        ->assertInertiaFlash('toast.type', 'error');

    $this->actingAs($this->giver)
        ->post(route('member.checkout.store', $this->ball->slug), ['amount' => 20, 'farm_ball_amount' => 5])
        ->assertInertiaFlash('toast.type', 'error');

    expect(PondPurchase::count())->toBe(0);
});

test('the toss screens offer the Farm Ball only to members who can toss it', function () {
    foreach ([route('member.ponds.index') => 'ponds', route('dashboard') => 'balls', route('members.show', 'jamie') => 'balls'] as $url => $prop) {
        $this->actingAs($this->giver)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has($prop, 2)
            ->where('farmBall.ball.id', $this->farmBall->id)
            ->where('farmBall.ball.image_url', '/askupon/balls/golf-farm.webp')
            ->where('farmBall.ball.suggested_amounts', [100, 500, 1000])
            ->where('farmBall.recipient_name', 'Andrew Farmer')
            ->where('farmBall.fee_free', true));

        $this->actingAs($this->andrew)->get($url)->assertInertia(fn (Assert $page) => $page->has($prop, 1)->where('farmBall', null));
    }
});

test('skipping One More Toss charges only for the ball that was chosen', function () {
    $this->actingAs($this->giver)
        ->post(route('member.checkout.store', $this->ball->slug), ['amount' => 20, 'recipient_id' => $this->friend->id, 'farm_ball_amount' => null])
        ->assertRedirect();

    $purchase = PondPurchase::sole();

    expect($purchase->paymentTotalCents())->toBe(2000)->and($purchase->sharesPayment())->toBeFalse();
});

test('a Farm Ball added at checkout has to be a proper amount', function (string $amount) {
    $this->actingAs($this->giver)
        ->post(route('member.checkout.store', $this->ball->slug), ['amount' => 20, 'farm_ball_amount' => $amount])
        ->assertSessionHasErrors('farm_ball_amount');

    expect(PondPurchase::count())->toBe(0);
})->with(['zero' => '0', 'negative' => '-5', 'half a dollar' => '0.50', 'too much' => '10000.01', 'words' => 'lots']);

test('one payment covers both balls and each member gets their own share', function () {
    $lead = tossWithFarmBall();
    $farm = $lead->addOn;

    expect($farm)
        ->recipient_id->toBe($this->andrew->id)
        ->amount_cents->toBe(500)
        ->fee_cents->toBe(0)
        ->gateway_session_id->toBeNull()
        ->and($lead)->recipient_id->toBe($this->friend->id)->fee_cents->toBe(200);

    $this->actingAs($this->giver)->get(route('payments.sandbox.show', $lead))->assertInertia(fn (Assert $page) => $page
        ->where('totalCents', 2500)
        ->where('addOn.amount_cents', 500));
    $this->actingAs($this->giver)->get(route('payments.sandbox.show', $farm))->assertNotFound();

    $this->actingAs($this->giver)->post(route('payments.sandbox.complete', $lead), ['outcome' => 'pay'])->assertRedirect(route('payments.return', $lead));
    $this->actingAs($this->giver)->get(route('payments.return', $lead))->assertRedirect(route('member.ponds.owned'));

    $lead->refresh();
    $farm->refresh();

    // 2.9% of $25 plus 30 cents is $1.03, split between the two.
    expect($lead->processing_fee_cents + $farm->processing_fee_cents)->toBe(103)
        ->and($lead->net_cents)->toBe(2000 - 200 - $lead->processing_fee_cents)
        ->and($farm->net_cents)->toBe(500 - $farm->processing_fee_cents)
        ->and($farm->gateway_payment_id)->toBe($lead->gateway_payment_id)
        ->and((int) $this->friend->walletEntries()->sum('amount_cents'))->toBe($lead->net_cents)
        ->and((int) $this->andrew->walletEntries()->sum('amount_cents'))->toBe($farm->net_cents);
});

test('a declined or cancelled payment stops both balls', function (string $how, PurchaseStatus $status) {
    $lead = tossWithFarmBall();

    $how === 'decline'
        ? $this->actingAs($this->giver)->post(route('payments.sandbox.complete', $lead), ['outcome' => 'decline'])
        : $this->actingAs($this->giver)->get(route('payments.cancel', $lead));

    expect(PondPurchase::pluck('status')->all())->toBe([$status, $status]);
})->with([['decline', PurchaseStatus::FAILED], ['cancel', PurchaseStatus::CANCELLED]]);

test('Stripe is sent both balls as separate lines, and one webhook pays for both', function () {
    $lead = paidStripeBundle();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/checkout/sessions')
        && count($request['line_items']) === 2
        && $request['line_items'][0]['price_data']['unit_amount'] === 2000
        && $request['line_items'][1]['price_data']['unit_amount'] === 500
        && $request['line_items'][1]['price_data']['product_data']['name'] === 'Farm Ball for Andrew Farmer');

    expect($lead)->status->toBe(PurchaseStatus::PAID)->processing_fee_cents->toBe(82)
        ->and($lead->addOn)->status->toBe(PurchaseStatus::PAID)->processing_fee_cents->toBe(21)->net_cents->toBe(479);
});

test('refunding one ball gives back only its own money', function () {
    $lead = paidStripeBundle();

    $this->actingAs($this->admin)->post(route('admin.payments.refund', $lead->addOn))->assertRedirect();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/refunds') && $request['amount'] === 500);

    expect($lead->fresh()->isPaid())->toBeTrue()
        ->and($lead->addOn->fresh())->status->toBe(PurchaseStatus::REFUNDED)->refunded_cents->toBe(500)
        ->and((int) $this->andrew->walletEntries()->sum('amount_cents'))->toBe(0)
        ->and((int) $this->friend->walletEntries()->sum('amount_cents'))->toBe($lead->fresh()->net_cents);
});

test('a ball paid for in another currency is refunded its own share in that currency', function () {
    $lead = paidStripeBundle(charge: ['amount' => 2301, 'currency' => 'eur']);

    expect($lead->presentment_amount_cents + $lead->addOn->presentment_amount_cents)->toBe(2301);

    $this->actingAs($this->admin)->post(route('admin.payments.refund', $lead->addOn))->assertRedirect();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/refunds')
        && $request['amount'] === $lead->addOn->presentment_amount_cents);
});

test('no minimum fee is taken from a fee free Farm Ball that settles in another currency', function () {
    $lead = paidStripeBundle(transaction: ['amount' => 2300, 'fee' => 95, 'currency' => 'eur']);

    expect($lead->addOn)->fee_cents->toBe(0)->payout_status->toBe(PayoutStatus::CREDITED);
});

test('a full refund or a lost dispute in Stripe takes both balls back', function (array $event) {
    $lead = paidStripeBundle();

    postFarmWebhook($event);

    expect($lead->fresh())->status->toBe(PurchaseStatus::REFUNDED)->refunded_cents->toBe(2000)
        ->and($lead->addOn->fresh())->status->toBe(PurchaseStatus::REFUNDED)->refunded_cents->toBe(500)
        ->and((int) $this->andrew->walletEntries()->sum('amount_cents'))->toBe(0)
        ->and((int) $this->friend->walletEntries()->sum('amount_cents'))->toBe(0);
})->with([
    'refund' => [['type' => 'charge.refunded', 'data' => ['object' => ['payment_intent' => 'pi_farm', 'refunded' => true, 'amount_refunded' => 2500]]]],
    'dispute' => [['type' => 'charge.dispute.closed', 'data' => ['object' => ['id' => 'dp_1', 'payment_intent' => 'pi_farm', 'status' => 'lost', 'amount' => 2500]]]],
]);

test('an admin chooses who Farm Balls go to by username or email', function () {
    $save = fn (array $data) => $this->actingAs($this->admin)->put(route('admin.stripe.farm-ball.update'), $data);

    $save(['recipient' => '@jamie', 'fee_free' => false])->assertRedirect(route('admin.stripe.edit'));
    expect(PaymentSetting::current())->farm_ball_recipient_id->toBe($this->friend->id)->farm_ball_fee_free->toBeFalse();

    $save(['recipient' => $this->andrew->email, 'fee_free' => true])->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->get(route('admin.stripe.edit'))->assertInertia(fn (Assert $page) => $page
        ->where('farmBall.recipient.login', 'andrew')
        ->where('farmBall.fee_free', true));

    $save(['recipient' => 'nobody', 'fee_free' => true])->assertSessionHasErrors('recipient');

    User::factory()->create(['username' => 'kid', 'date_of_birth' => now()->subYears(12)]);
    $save(['recipient' => 'kid', 'fee_free' => true])->assertSessionHasErrors('recipient');

    $this->actingAs($this->giver)->put(route('admin.stripe.farm-ball.update'), ['recipient' => 'jamie', 'fee_free' => true])->assertForbidden();
    expect(PaymentSetting::current()->farm_ball_recipient_id)->toBe($this->andrew->id);
});

test('the homepage button opens the Farm Ball for a member', function () {
    $this->actingAs($this->giver)->get(route('farm-ball'))->assertRedirect(route('member.ponds.index', ['toss' => 'farm']));

    $this->actingAs($this->giver)
        ->get(route('member.ponds.index', ['toss' => 'farm']))
        ->assertInertia(fn (Assert $page) => $page->where('openBallId', $this->farmBall->id));
});

test('a visitor who came to toss a Farm Ball gets back to it after signing in', function () {
    $this->get(route('farm-ball'))->assertRedirect(route('register'));

    $this->post(route('login.store'), ['email' => $this->giver->email, 'password' => 'password']);

    $this->get(route('dashboard'))->assertRedirect(route('member.ponds.index', ['toss' => 'farm']));
    $this->get(route('dashboard'))->assertOk();
});

test('Flirt and Support a Creator balls are kept but cannot be seen or tossed', function (PondCategory $category) {
    $hidden = Pond::factory()->create(['category' => $category]);

    $this->actingAs($this->giver)->get(route('member.ponds.index'))->assertInertia(fn (Assert $page) => $page
        ->has('ponds', 2)
        ->where('categories', fn ($categories) => collect($categories)->pluck('label')->all() === ['Dream', 'Fun', 'Treat', 'Boost', 'The Farm Ball']));
    $this->get(route('ponds.index'))->assertInertia(fn (Assert $page) => $page->has('ponds', 2));
    $this->get(route('ponds.show', $hidden))->assertNotFound();
    $this->actingAs($this->giver)->post(route('member.checkout.store', $hidden->slug))->assertNotFound();

    $this->actingAs($this->admin)->get(route('admin.ponds.index'))->assertInertia(fn (Assert $page) => $page->has('ponds.data', 3));
})->with([PondCategory::FLIRT, PondCategory::CREATOR]);

test('the migration gives an existing site its Farm Ball once', function () {
    $migration = require database_path('migrations/2026_12_23_053847_add_the_farm_ball.php');
    $this->farmBall->forceDelete();

    $migration->up();
    $migration->up();

    expect(Pond::query()->where('category', 'farm')->sole())->name->toBe('Farm Ball')->canBeTossed()->toBeTrue();

    $this->seed(PondSeeder::class);
    expect(Pond::query()->where('category', 'farm')->count())->toBe(1);
});
