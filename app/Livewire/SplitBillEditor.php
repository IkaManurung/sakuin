<?php

namespace App\Livewire;

use App\Models\SplitBill;
use App\Models\SplitBillItem;
use App\Models\SplitGroup;
use App\Models\SplitMember;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DebtSimplificationService;
use App\Services\SplitBillService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

class SplitBillEditor extends Component
{
    public ?int $billId = null;
    public string $title = '';
    public ?int $groupId = null;
    public ?int $paidByMemberId = null;
    public ?int $walletId = null;

    public int $taxAmount = 0;
    public int $serviceFee = 0;
    public int $deliveryFee = 0;
    public int $discountAmount = 0;

    // Input item baru
    public ?int $itemMemberId = null;
    public string $itemName = '';
    public int $itemBasePrice = 0;

    // Input anggota cepat
    public string $newMemberName = '';
    public string $newMemberWa = '';

    public ?string $flashMessage = null;

    public function mount(?SplitBill $bill = null): void
    {
        $user = $this->currentUser();
        $this->walletId = $user->wallets()->first()?->id;

        $group = SplitGroup::where('user_id', $user->id)->with('members')->first();
        if (! $group) {
            $group = SplitGroup::create([
                'user_id' => $user->id,
                'name' => 'Geng Kos & Tugas',
                'invite_token' => Str::lower(Str::random(12)),
            ]);

            SplitMember::create([
                'split_group_id' => $group->id,
                'name' => $user->name,
                'is_owner' => true,
            ]);
        }

        $this->groupId = $group->id;
        $ownerMember = $group->members()->where('is_owner', true)->first() ?? $group->members()->first();

        if ($bill && $bill->exists) {
            $this->billId = $bill->id;
            $this->title = $bill->title;
            $this->groupId = $bill->split_group_id ?? $group->id;
            $this->paidByMemberId = $bill->paid_by_member_id ?? $ownerMember?->id;
            $this->taxAmount = (int) $bill->tax_amount;
            $this->serviceFee = (int) $bill->service_fee;
            $this->deliveryFee = (int) $bill->delivery_fee;
            $this->discountAmount = (int) $bill->discount_amount;
        } else {
            $this->title = 'Patungan Makan Malam';
            $this->paidByMemberId = $ownerMember?->id;
        }

        $this->itemMemberId = $ownerMember?->id;
    }

    public function addMember(): void
    {
        $this->validate([
            'newMemberName' => 'required|string|max:60',
            'newMemberWa' => 'nullable|string|max:30',
        ]);

        SplitMember::create([
            'split_group_id' => $this->groupId,
            'name' => $this->newMemberName,
            'contact_wa' => $this->newMemberWa ?: null,
            'is_owner' => false,
        ]);

        $this->newMemberName = '';
        $this->newMemberWa = '';
        $this->flashMessage = 'Anggota grup ditambahkan.';
    }

    public function saveBillMeta(SplitBillService $service): void
    {
        $this->validate([
            'title' => 'required|string|max:120',
            'taxAmount' => 'integer|min:0',
            'serviceFee' => 'integer|min:0',
            'deliveryFee' => 'integer|min:0',
            'discountAmount' => 'integer|min:0',
        ]);

        $user = $this->currentUser();

        $bill = SplitBill::updateOrCreate(
            ['id' => $this->billId],
            [
                'user_id' => $user->id,
                'split_group_id' => $this->groupId,
                'paid_by_member_id' => $this->paidByMemberId,
                'public_token' => $this->billId
                    ? SplitBill::find($this->billId)?->public_token ?? (string) Str::ulid()
                    : (string) Str::ulid(),
                'title' => $this->title,
                'tax_amount' => $this->taxAmount,
                'service_fee' => $this->serviceFee,
                'delivery_fee' => $this->deliveryFee,
                'discount_amount' => $this->discountAmount,
            ]
        );

        $this->billId = $bill->id;
        $service->recalculate($bill);
        $this->flashMessage = 'Rincian biaya & proporsi diperbarui.';
    }

    public function addItem(SplitBillService $service): void
    {
        $this->validate([
            'itemMemberId' => 'required|exists:split_members,id',
            'itemName' => 'required|string|max:100',
            'itemBasePrice' => 'required|integer|min:1',
        ]);

        if (! $this->billId) {
            $this->saveBillMeta($service);
        }

        SplitBillItem::create([
            'split_bill_id' => $this->billId,
            'split_member_id' => $this->itemMemberId,
            'item_name' => $this->itemName,
            'base_price' => $this->itemBasePrice,
            'final_share' => $this->itemBasePrice,
        ]);

        $bill = SplitBill::findOrFail($this->billId);
        $service->recalculate($bill);

        $this->itemName = '';
        $this->itemBasePrice = 0;
        $this->flashMessage = 'Item ditambahkan & proporsi dihitung ulang.';
    }

    public function removeItem(int $itemId, SplitBillService $service): void
    {
        if (! $this->billId) {
            return;
        }

        SplitBillItem::where('split_bill_id', $this->billId)->where('id', $itemId)->delete();
        $bill = SplitBill::findOrFail($this->billId);
        $service->recalculate($bill);
        $this->flashMessage = 'Item dihapus.';
    }

    public function syncToReceivables(SplitBillService $service): void
    {
        if (! $this->billId || ! $this->walletId) {
            return;
        }

        $user = $this->currentUser();
        $bill = SplitBill::findOrFail($this->billId);
        $wallet = Wallet::where('user_id', $user->id)->findOrFail($this->walletId);

        $ownerMember = SplitMember::where('split_group_id', $this->groupId)
            ->where('is_owner', true)
            ->first();

        $tx = $service->syncReceivableOut($bill, $wallet, $ownerMember?->id ?? 0);

        $this->flashMessage = $tx
            ? 'Piutang talangan tersinkron: Rp' . number_format($tx->amount, 0, ',', '.')
            : 'Tidak ada sisa tagihan anggota lain yang perlu ditalangi.';
    }

    private function currentUser(): User
    {
        return Auth::check()
            ? Auth::user()
            : User::where('email', 'demo@sakuin.test')->firstOrFail();
    }

    public function render(DebtSimplificationService $simplifier)
    {
        $group = SplitGroup::with('members')->find($this->groupId);
        $members = $group?->members ?? collect();

        $bill = $this->billId
            ? SplitBill::with(['items.member', 'paidByMember'])->find($this->billId)
            : null;

        $netBalances = [];
        foreach ($members as $m) {
            $netBalances[$m->id] = 0;
        }

        if ($bill) {
            $payerId = $bill->paid_by_member_id;
            if ($payerId && isset($netBalances[$payerId])) {
                $netBalances[$payerId] += (int) $bill->grand_total;
            }
            foreach ($bill->items as $item) {
                if (! $item->is_paid && isset($netBalances[$item->split_member_id])) {
                    $netBalances[$item->split_member_id] -= (int) $item->final_share;
                }
            }
        }

        $settlements = $simplifier->simplify($netBalances);
        $memberNames = $members->pluck('name', 'id');
        $wallets = Wallet::where('user_id', $this->currentUser()->id)->get();

        return view('livewire.split-bill-editor', compact(
            'bill',
            'members',
            'settlements',
            'memberNames',
            'wallets'
        ))->layout('components.layouts.app');
    }
}