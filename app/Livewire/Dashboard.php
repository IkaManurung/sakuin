<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Envelope;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Services\CommandParserService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Dashboard extends Component
{
    public string $commandText = '';
    public array $preview = [];
    public bool $showManualForm = false;
    public ?string $flashMessage = null;
    public ?string $errorMessage = null;

    // Form transaksi standar
    public string $manualType = 'expense';
    public ?int $manualWalletId = null;
    public ?int $toWalletId = null;
    public ?int $manualEnvelopeId = null;
    public ?int $manualCategoryId = null;
    public int $manualAmount = 0;
    public string $manualDescription = '';

    // Form tambah wallet & envelope ringkas
    public string $newWalletName = '';
    public int $newWalletBalance = 0;
    public string $newEnvelopeName = '';
    public string $newEnvelopeType = 'personal';
    public int $newEnvelopeAllocated = 0;
    public bool $newEnvelopeLocked = false;

    public function mount(): void
    {
        $user = $this->currentUser();
        $this->manualWalletId = $user->wallets()->first()?->id;
        $this->toWalletId = $user->wallets()->skip(1)->first()?->id ?? $this->manualWalletId;
        $this->manualEnvelopeId = $user->envelopes()->where('type', 'personal')->first()?->id
            ?? $user->envelopes()->where('type', '!=', 'smoother')->first()?->id;
        $this->manualCategoryId = Category::where('type', 'expense')->first()?->id;
    }

    public function updatedCommandText(CommandParserService $parser): void
    {
        $this->errorMessage = null;
        $this->preview = trim($this->commandText) === ''
            ? []
            : $parser->parse($this->currentUser(), $this->commandText);
    }

    public function submitCommand(CommandParserService $parser): void
    {
        $this->errorMessage = null;
        $this->flashMessage = null;

        $user = $this->currentUser();
        $parsed = $parser->parse($user, $this->commandText);

        if ($parsed['amount'] <= 0) {
            $this->errorMessage = 'Nominal belum terbaca. Contoh: geprek 18k gopay atau cetak banner 120k bca #himpunan';
            return;
        }

        $wallet = $parsed['wallet_id']
            ? Wallet::where('user_id', $user->id)->find($parsed['wallet_id'])
            : Wallet::where('user_id', $user->id)->first();

        if (! $wallet) {
            $this->errorMessage = 'Buat minimal 1 dompet terlebih dahulu.';
            return;
        }

        $envelope = $parsed['envelope_id']
            ? Envelope::where('user_id', $user->id)->find($parsed['envelope_id'])
            : Envelope::where('user_id', $user->id)->where('type', 'personal')->first();

        DB::transaction(function () use ($user, $wallet, $envelope, $parsed) {
            $totalAmount = $parsed['amount'];
            $splitCount = $parsed['split_count'];

            if ($splitCount > 1) {
                $personalShare = (int) floor($totalAmount / $splitCount);
                $receivableShare = $totalAmount - $personalShare;

                Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'envelope_id' => $envelope?->id,
                    'category_id' => $parsed['category_id'],
                    'type' => 'expense',
                    'amount' => $personalShare,
                    'description' => $parsed['description'] . " (porsi 1/{$splitCount})",
                    'raw_command' => $parsed['raw_command'],
                    'transaction_date' => now(),
                ]);

                Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'envelope_id' => null,
                    'category_id' => $parsed['category_id'],
                    'type' => 'receivable_out',
                    'amount' => $receivableShare,
                    'description' => 'Talangan: ' . $parsed['description'],
                    'raw_command' => $parsed['raw_command'],
                    'transaction_date' => now(),
                ]);

                if ($envelope) {
                    $envelope->decrement('allocated_amount', min($envelope->allocated_amount, $personalShare));
                }
            } else {
                Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'envelope_id' => $envelope?->id,
                    'category_id' => $parsed['category_id'],
                    'type' => 'expense',
                    'amount' => $totalAmount,
                    'description' => $parsed['description'],
                    'raw_command' => $parsed['raw_command'],
                    'transaction_date' => now(),
                ]);

                if ($envelope) {
                    $envelope->decrement('allocated_amount', min($envelope->allocated_amount, $totalAmount));
                }
            }

            $wallet->decrement('balance', $totalAmount);
        });

        $this->commandText = '';
        $this->preview = [];
        $this->flashMessage = 'Transaksi cepat tersimpan.';
    }

    public function saveManualTransaction(): void
    {
        $this->errorMessage = null;
        $this->flashMessage = null;

        $this->validate([
            'manualType' => 'required|in:income,expense,transfer,receivable_paid',
            'manualWalletId' => 'required|exists:wallets,id',
            'manualAmount' => 'required|integer|min:1',
            'manualDescription' => 'required|string|max:160',
            'toWalletId' => 'required_if:manualType,transfer|nullable|different:manualWalletId|exists:wallets,id',
        ]);

        $user = $this->currentUser();
        $wallet = Wallet::where('user_id', $user->id)->findOrFail($this->manualWalletId);
        $envelope = ($this->manualType === 'receivable_paid' || ! $this->manualEnvelopeId)
            ? null
            : Envelope::where('user_id', $user->id)->find($this->manualEnvelopeId);

        DB::transaction(function () use ($user, $wallet, $envelope) {
            if ($this->manualType === 'transfer') {
                $targetWallet = Wallet::where('user_id', $user->id)->findOrFail($this->toWalletId);

                Transaction::create([
                    'user_id' => $user->id,
                    'wallet_id' => $wallet->id,
                    'envelope_id' => null,
                    'category_id' => null,
                    'type' => 'transfer',
                    'amount' => $this->manualAmount,
                    'description' => "Transfer ke {$targetWallet->name}: {$this->manualDescription}",
                    'transaction_date' => now(),
                ]);

                $wallet->decrement('balance', $this->manualAmount);
                $targetWallet->increment('balance', $this->manualAmount);
                return;
            }

            Transaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'envelope_id' => $envelope?->id,
                'category_id' => $this->manualType === 'receivable_paid' ? null : $this->manualCategoryId,
                'type' => $this->manualType,
                'amount' => $this->manualAmount,
                'description' => $this->manualType === 'receivable_paid'
                    ? 'Pelunasan talangan: ' . $this->manualDescription
                    : $this->manualDescription,
                'transaction_date' => now(),
            ]);

            if ($this->manualType === 'income' || $this->manualType === 'receivable_paid') {
                $wallet->increment('balance', $this->manualAmount);
                if ($this->manualType === 'income') {
                    $envelope?->increment('allocated_amount', $this->manualAmount);
                }
            } else {
                $wallet->decrement('balance', $this->manualAmount);
                if ($envelope) {
                    $envelope->decrement('allocated_amount', min($envelope->allocated_amount, $this->manualAmount));
                }
            }
        });

        $this->manualAmount = 0;
        $this->manualDescription = '';
        $this->showManualForm = false;
        $this->flashMessage = $this->manualType === 'receivable_paid'
            ? 'Pelunasan piutang tersimpan.'
            : 'Transaksi manual tersimpan.';
    }

    public function addWallet(): void
    {
        $this->validate([
            'newWalletName' => 'required|string|max:50',
            'newWalletBalance' => 'required|integer|min:0',
        ]);

        $user = $this->currentUser();
        $slug = str($this->newWalletName)->slug()->toString();

        Wallet::updateOrCreate(
            ['user_id' => $user->id, 'slug' => $slug],
            ['name' => $this->newWalletName, 'balance' => $this->newWalletBalance]
        );

        $this->newWalletName = '';
        $this->newWalletBalance = 0;
        $this->flashMessage = 'Dompet diperbarui.';
    }

    public function addEnvelope(): void
    {
        $this->validate([
            'newEnvelopeName' => 'required|string|max:60',
            'newEnvelopeType' => 'required|in:personal,organization,savings',
            'newEnvelopeAllocated' => 'required|integer|min:0',
        ]);

        $user = $this->currentUser();
        $slug = str($this->newEnvelopeName)->slug()->toString();

        Envelope::create([
            'user_id' => $user->id,
            'name' => $this->newEnvelopeName,
            'tag_slug' => $slug,
            'type' => $this->newEnvelopeType,
            'allocated_amount' => $this->newEnvelopeAllocated,
            'is_locked' => $this->newEnvelopeLocked || $this->newEnvelopeType === 'organization',
        ]);

        $this->newEnvelopeName = '';
        $this->newEnvelopeAllocated = 0;
        $this->newEnvelopeLocked = false;
        $this->flashMessage = 'Kantong virtual ditambahkan.';
    }

    public function switchToDemo(): void
    {
        $demo = User::where('email', 'demo@sakuin.test')->firstOrFail();
        Auth::login($demo);
        session()->regenerate();

        $this->mount();
        $this->errorMessage = null;
        $this->flashMessage = "Masuk ke akun demo ({$demo->email}).";
    }

    private function currentUser(): User
    {
        if (Auth::check()) {
            return Auth::user();
        }

        // Fallback demo agar halaman langsung bisa dibuka saat awal pengembangan
        return User::where('email', 'demo@sakuin.test')->firstOrFail();
    }

    public function render()
    {
        $user = $this->currentUser();
        $wallets = Wallet::where('user_id', $user->id)->orderBy('name')->get();
        $envelopes = Envelope::where('user_id', $user->id)
            ->where('type', '!=', 'smoother')
            ->orderBy('type')
            ->get();

        $totalPhysical = (int) $wallets->sum('balance');
        $orgLockedAmount = (int) $envelopes->where('type', 'organization')->sum('allocated_amount');
        $lockedAmount = (int) $envelopes->where('is_locked', true)->sum('allocated_amount');
        $personalBalance = max(0, $totalPhysical - $orgLockedAmount);
        $safeSpendable = max(0, $totalPhysical - $lockedAmount);

        $orgWalletIds = Transaction::where('user_id', $user->id)
            ->whereHas('envelope', fn ($q) => $q->where('type', 'organization'))
            ->pluck('wallet_id')
            ->unique();

        $orgWallets = $wallets->whereIn('id', $orgWalletIds)->values();
        $personalWallets = $wallets->reject(fn ($w) => $orgWalletIds->contains($w->id))->values();

        if ($personalWallets->isEmpty() && $orgWallets->isEmpty()) {
            $personalWallets = $wallets;
        }

        $receivablesOut = (int) Transaction::where('user_id', $user->id)->where('type', 'receivable_out')->sum('amount');
        $receivablesPaid = (int) Transaction::where('user_id', $user->id)->where('type', 'receivable_paid')->sum('amount');
        $openReceivables = max(0, $receivablesOut - $receivablesPaid);

        $transactions = Transaction::with(['wallet', 'envelope', 'category'])
            ->where('user_id', $user->id)
            ->latest('transaction_date')
            ->limit(15)
            ->get();

        $categories = Category::whereNull('user_id')->orWhere('user_id', $user->id)->orderBy('name')->get();

        $pureExpenseByCategory = Transaction::with('category')
            ->where('user_id', $user->id)
            ->where('type', 'expense')
            ->where(function ($q) {
                $q->whereNull('envelope_id')
                    ->orWhereHas('envelope', fn ($sub) => $sub->where('type', '!=', 'organization'));
            })
            ->get()
            ->groupBy(fn ($tx) => $tx->category?->name ?? 'Lainnya')
            ->map(fn ($items) => (int) $items->sum('amount'));

        $chartLabels = $pureExpenseByCategory->keys()->values()->all();
        $chartValues = $pureExpenseByCategory->values()->all();

        return view('livewire.dashboard', compact(
            'wallets',
            'personalWallets',
            'orgWallets',
            'envelopes',
            'totalPhysical',
            'orgLockedAmount',
            'personalBalance',
            'lockedAmount',
            'safeSpendable',
            'openReceivables',
            'transactions',
            'categories',
            'chartLabels',
            'chartValues'
        ));
    }
}