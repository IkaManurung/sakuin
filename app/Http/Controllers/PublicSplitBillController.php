<?php

namespace App\Http\Controllers;

use App\Models\SplitBill;
use App\Models\SplitBillItem;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicSplitBillController extends Controller
{
    public function show(string $token): View
    {
        $bill = SplitBill::with(['user', 'items.member', 'paidByMember'])
            ->where('public_token', $token)
            ->firstOrFail();

        return view('split.public', compact('bill'));
    }

    public function confirmItemPayment(Request $request, string $token, SplitBillItem $item): RedirectResponse
    {
        $bill = SplitBill::where('public_token', $token)->firstOrFail();
        abort_unless($item->split_bill_id === $bill->id, 404);

        $data = $request->validate([
            'proof' => ['nullable', 'image', 'max:3072'],
        ]);

        DB::transaction(function () use ($request, $bill, $item) {
            if ($request->hasFile('proof')) {
                $path = $request->file('proof')->store('split-proofs', 'public');
                $item->proof_image = $path;
            }

            if (! $item->is_paid) {
                $item->is_paid = true;
                $item->paid_at = now();
                $item->save();

                $wallet = $bill->user->wallets()->first();
                if ($wallet) {
                    Transaction::create([
                        'user_id' => $bill->user_id,
                        'wallet_id' => $wallet->id,
                        'envelope_id' => null,
                        'category_id' => null,
                        'split_bill_id' => $bill->id,
                        'type' => 'receivable_paid',
                        'amount' => $item->final_share,
                        'description' => "Pelunasan Split-Bill: {$item->item_name} ({$item->member?->name})",
                        'transaction_date' => now(),
                    ]);
                }
            } else {
                $item->save();
            }

            $bill->refresh()->load('items');
            if ($bill->items->isNotEmpty() && $bill->items->every(fn ($i) => $i->is_paid)) {
                $bill->update(['status' => 'settled']);
            }
        });

        return back()->with('status', 'Pembayaran item tercatat & disinkronkan.');
    }
}