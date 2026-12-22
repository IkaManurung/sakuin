<?php

namespace App\Services;

use App\Models\SplitBill;
use App\Models\SplitBillItem;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

class SplitBillService
{
    /**
     * Hitung ulang pembagian proporsional seluruh item pada sebuah SplitBill.
     */
    public function recalculate(SplitBill $bill): SplitBill
    {
        return DB::transaction(function () use ($bill) {
            $bill->load('items');
            $items = $bill->items;

            $subtotal = (int) $items->sum('base_price');
            $extraTotal = (int) $bill->tax_amount + (int) $bill->service_fee + (int) $bill->delivery_fee;
            $discountTotal = (int) $bill->discount_amount;
            $grandTotal = max(0, $subtotal + $extraTotal - $discountTotal);

            if ($items->isNotEmpty() && $subtotal > 0) {
                $allocatedExtras = 0;
                $allocatedDiscounts = 0;

                foreach ($items as $item) {
                    $ratio = $item->base_price / $subtotal;
                    $extraShare = (int) round($extraTotal * $ratio);
                    $discountShare = (int) round($discountTotal * $ratio);

                    $item->proportional_extra = $extraShare;
                    $item->proportional_discount = $discountShare;
                    $item->final_share = max(0, $item->base_price + $extraShare - $discountShare);
                    $item->save();

                    $allocatedExtras += $extraShare;
                    $allocatedDiscounts += $discountShare;
                }

                // Koreksi selisih pembulatan ke item dengan base_price terbesar
                /** @var SplitBillItem $anchor */
                $anchor = $items->sortByDesc('base_price')->first();
                $diffExtra = $extraTotal - $allocatedExtras;
                $diffDiscount = $discountTotal - $allocatedDiscounts;

                if ($diffExtra !== 0 || $diffDiscount !== 0) {
                    $anchor->proportional_extra += $diffExtra;
                    $anchor->proportional_discount += $diffDiscount;
                    $anchor->final_share = max(
                        0,
                        $anchor->base_price + $anchor->proportional_extra - $anchor->proportional_discount
                    );
                    $anchor->save();
                }
            }

            $bill->update([
                'subtotal' => $subtotal,
                'grand_total' => $grandTotal,
            ]);

            return $bill->fresh(['items', 'paidByMember', 'group.members']);
        });
    }

    /**
     * Catat piutang talangan awal (receivable_out) untuk porsi anggota selain pembayar.
     */
    public function syncReceivableOut(SplitBill $bill, Wallet $wallet, int $ownerMemberId): ?Transaction
    {
        $bill->loadMissing('items');

        $othersShare = (int) $bill->items
            ->where('split_member_id', '!=', $ownerMemberId)
            ->where('is_paid', false)
            ->sum('final_share');

        if ($othersShare <= 0) {
            return null;
        }

        $existing = Transaction::where('split_bill_id', $bill->id)
            ->where('type', 'receivable_out')
            ->first();

        if ($existing) {
            $existing->update([
                'amount' => $othersShare,
                'description' => "Talangan Split-Bill: {$bill->title}",
            ]);
            return $existing;
        }

        return Transaction::create([
            'user_id' => $bill->user_id,
            'wallet_id' => $wallet->id,
            'envelope_id' => null,
            'category_id' => null,
            'split_bill_id' => $bill->id,
            'type' => 'receivable_out',
            'amount' => $othersShare,
            'description' => "Talangan Split-Bill: {$bill->title}",
            'transaction_date' => now(),
        ]);
    }
}