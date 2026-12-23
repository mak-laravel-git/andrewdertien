<?php

namespace App\Support\Payments;

use App\Models\PondPurchase;
use App\Models\User;
use App\Models\WalletEntry;
use App\Support\Wallet\WalletException;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Clears away payments made while trying the site out in test mode, along with what they added to
 * members' wallets. A payment made with real money is a record that has to stay, and is never deleted.
 */
class TestPayments
{
    /**
     * Delete one test payment, together with any ball paid for in the same payment.
     *
     * @throws WalletException when it has to stay, with the reason
     */
    public function delete(PondPurchase $purchase): void
    {
        $purchases = $purchase->samePayment();

        if ($purchases->contains(fn (PondPurchase $each): bool => ! $each->is_test)) {
            throw new WalletException('Only test payments can be deleted. A real payment stays on record.');
        }

        // The same locks as crediting the wallet, so money cannot be added for a payment that is going.
        $locks = $purchases->map(fn (PondPurchase $each): Lock => Cache::lock("wallet-settle:{$each->id}", 60));
        $held = $locks->takeWhile(fn (Lock $lock): bool => $lock->get());

        try {
            if ($held->count() < $locks->count()) {
                throw new WalletException('This payment is being processed right now. Please try again in a moment.');
            }

            DB::transaction(fn () => $this->remove($purchases->pluck('id')->all()));
        } finally {
            $held->each(fn (Lock $lock) => $lock->release());
        }
    }

    /**
     * Delete every test payment that can be deleted.
     *
     * @return array{deleted: int, kept: int}
     */
    public function deleteAll(): array
    {
        $before = $this->count();

        PondPurchase::query()->where('is_test', true)->whereNull('bundled_with_id')->lazyById(100)
            ->each(function (PondPurchase $purchase): void {
                try {
                    $this->delete($purchase);
                } catch (WalletException) {
                    // It stays, and is counted below.
                }
            });

        $kept = $this->count();

        return ['deleted' => $before - $kept, 'kept' => $kept];
    }

    public function count(): int
    {
        return PondPurchase::query()->where('is_test', true)->count();
    }

    /**
     * @param  array<int, int>  $purchaseIds
     *
     * @throws WalletException
     */
    private function remove(array $purchaseIds): void
    {
        $entries = WalletEntry::query()->whereIn('purchase_id', $purchaseIds)->get();

        $entries->groupBy('user_id')->each(function (Collection $lines, int $userId): void {
            // Held until the end, so the member cannot withdraw this money while it is being removed.
            $member = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $removed = (int) $lines->sum('amount_cents');
            $balance = (int) WalletEntry::query()->where('user_id', $userId)->sum('amount_cents');

            // Going below zero would be paid off with the member's next real earnings.
            if ($removed > 0 && $balance < $removed) {
                throw new WalletException("{$member->name} has already withdrawn this test money. Add it back under Wallets first, then delete the payment.");
            }
        });

        WalletEntry::query()->whereKey($entries->modelKeys())->delete();
        PondPurchase::query()->whereKey($purchaseIds)->delete();
    }
}
