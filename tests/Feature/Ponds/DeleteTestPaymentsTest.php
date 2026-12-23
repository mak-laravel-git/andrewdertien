<?php

use App\Enums\PayoutStatus;
use App\Enums\RoleEnum;
use App\Models\PondPurchase;
use App\Models\User;
use App\Models\WalletEntry;
use App\Support\Wallet\Wallet;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->admin->assignRole(RoleEnum::ADMIN->value);

    $this->member = User::factory()->adult()->create(['name' => 'Jamie Pond']);
    $this->member->assignRole(RoleEnum::USER->value);
});

/** A paid toss whose share is in the member's wallet. */
function tossInWallet(User $recipient, bool $isTest = true, array $attributes = []): PondPurchase
{
    $purchase = PondPurchase::factory()->paid()->create([
        'recipient_id' => $recipient->id,
        'is_test' => $isTest,
        'payout_status' => PayoutStatus::CREDITED,
        'net_cents' => 2000,
        ...$attributes,
    ]);

    app(Wallet::class)->creditPurchase($purchase, 2000);

    return $purchase;
}

test('only an admin can delete test payments', function () {
    $purchase = tossInWallet($this->member);

    $this->delete(route('admin.payments.destroy', $purchase))->assertRedirect(route('login'));

    $this->actingAs($this->member)->delete(route('admin.payments.destroy', $purchase))->assertForbidden();
    $this->delete(route('admin.payments.destroy-tests'))->assertForbidden();

    $this->assertModelExists($purchase);
});

test('the payments page says how many test payments there are', function () {
    tossInWallet($this->member);
    tossInWallet($this->member, isTest: false);

    $this->actingAs($this->admin)->get(route('admin.payments.index'))
        ->assertInertia(fn (Assert $page) => $page->where('testCount', 1)->where('canDelete', true));
});

test('deleting a test payment also takes its money out of the wallet', function () {
    $purchase = tossInWallet($this->member);
    $real = tossInWallet($this->member, isTest: false);

    $this->actingAs($this->admin)->from(route('admin.payments.index'))
        ->delete(route('admin.payments.destroy', $purchase))
        ->assertRedirect(route('admin.payments.index'));

    $this->assertModelMissing($purchase);
    $this->assertModelExists($real);

    expect(app(Wallet::class)->summary($this->member)['total_cents'])->toBe(2000)
        ->and(WalletEntry::sole()->purchase_id)->toBe($real->id);
});

test('a real payment is never deleted', function () {
    $purchase = tossInWallet($this->member, isTest: false);

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $purchase))->assertRedirect();
    $this->delete(route('admin.payments.destroy-tests'))->assertRedirect();

    $this->assertModelExists($purchase);

    expect(app(Wallet::class)->summary($this->member)['total_cents'])->toBe(2000);
});

test('balls paid for together are deleted together, from either one', function (bool $fromAddOn) {
    $lead = tossInWallet($this->member);
    $addOn = tossInWallet($this->member, attributes: ['bundled_with_id' => $lead->id, 'gateway_session_id' => null]);

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $fromAddOn ? $addOn : $lead));

    expect(PondPurchase::count())->toBe(0)->and(WalletEntry::count())->toBe(0);
})->with(['the ball' => false, 'the Farm Ball added to it' => true]);

test('a refunded test payment leaves the wallet as it was', function () {
    $purchase = tossInWallet($this->member);
    app(Wallet::class)->reversePurchase($purchase);

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $purchase));

    expect(PondPurchase::count())->toBe(0)->and(WalletEntry::count())->toBe(0);
});

test('test money that was already withdrawn cannot push a wallet below zero', function () {
    $purchase = tossInWallet($this->member);
    app(Wallet::class)->requestWithdrawal($this->member, 1500, 'bank', 'IBAN TEST');

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $purchase));
    $this->assertModelExists($purchase);

    app(Wallet::class)->adjust($this->member, 1500, 'Test withdrawal', $this->admin);

    $this->delete(route('admin.payments.destroy', $purchase));
    $this->assertModelMissing($purchase);

    expect(app(Wallet::class)->summary($this->member)['total_cents'])->toBe(0);
});

test('a payment being credited at this moment is left alone', function () {
    $purchase = tossInWallet($this->member);
    $lock = Cache::lock("wallet-settle:{$purchase->id}", 60);
    $lock->get();

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $purchase));
    $this->assertModelExists($purchase);

    $lock->release();

    $this->delete(route('admin.payments.destroy', $purchase));
    $this->assertModelMissing($purchase);
});

test('all test payments can be deleted at once, and one that has to stay does not stop the rest', function () {
    $real = tossInWallet($this->member, isTest: false);
    $spender = User::factory()->adult()->create();
    $stuck = tossInWallet($spender);
    app(Wallet::class)->requestWithdrawal($spender, 2000, 'bank', 'IBAN TEST');

    $lead = tossInWallet($this->member);
    tossInWallet($this->member, attributes: ['bundled_with_id' => $lead->id, 'gateway_session_id' => null]);
    PondPurchase::factory()->create(['is_test' => true]);

    $this->actingAs($this->admin)->delete(route('admin.payments.destroy-tests'))
        ->assertRedirect(route('admin.payments.index'));

    expect(PondPurchase::pluck('id')->all())->toEqualCanonicalizing([$real->id, $stuck->id]);
});
