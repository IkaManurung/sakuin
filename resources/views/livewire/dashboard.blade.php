<div class="min-h-screen bg-[#F7F6F2] text-[#18181B]">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#E5E2DC] pb-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-[#64646B]">Sakuin Ledger</p>
                <h1 class="text-2xl font-semibold tracking-tight">Ringkasan Keuangan</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    wire:click="switchToDemo"
                    class="px-3.5 py-2 rounded-lg border border-[#E5E2DC] bg-white text-sm hover:border-[#1F4E3D] transition"
                >
                    Demo Account
                </button>
                <button
                    type="button"
                    wire:click="$toggle('showManualForm')"
                    class="px-3.5 py-2 rounded-lg border border-[#E5E2DC] bg-white text-sm hover:border-[#18181B] transition"
                >
                    {{ $showManualForm ? 'Tutup Form Biasa' : '+ Form Transaksi Biasa' }}
                </button>
            </div>
        </div>

        @if($flashMessage)
            <div class="rounded-lg border border-[#1F4E3D]/30 bg-[#1F4E3D]/10 px-4 py-2.5 text-sm text-[#1F4E3D]">
                {{ $flashMessage }}
            </div>
        @endif

        @if($errorMessage)
            <div class="rounded-lg border border-[#B45309]/40 bg-[#B45309]/10 px-4 py-2.5 text-sm text-[#B45309]">
                {{ $errorMessage }}
            </div>
        @endif

        {{-- KPI Terpisah: Pribadi vs Himpunan vs Talangan --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-4">
                <p class="text-xs text-[#64646B]">Saldo Pribadi (Aman Dipakai)</p>
                <p class="text-2xl font-semibold tabular-nums mt-1 text-[#1F4E3D]">
                    Rp{{ number_format($personalBalance ?? max(0, $totalPhysical - ($orgLockedAmount ?? $lockedAmount)), 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-4">
                <p class="text-xs text-[#64646B]">Kas Himpunan (Terkunci)</p>
                <p class="text-2xl font-semibold tabular-nums mt-1 text-[#18181B]">
                    Rp{{ number_format($orgLockedAmount ?? $lockedAmount, 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-4">
                <p class="text-xs text-[#64646B]">Piutang Talangan Aktif</p>
                <p class="text-2xl font-semibold tabular-nums mt-1 text-[#B45309]">
                    Rp{{ number_format($openReceivables, 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Command Bar --}}
        <div class="bg-white border border-[#E5E2DC] rounded-xl p-4 space-y-2">
            <form wire:submit="submitCommand" class="flex flex-col sm:flex-row gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.200ms="commandText"
                    placeholder="Ketik cepat: geprek 18k gopay · cetak banner 120k bca #himpunan · kopi 95k qris /4"
                    class="flex-1 rounded-lg border border-[#E5E2DC] bg-[#F7F6F2] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#1F4E3D]"
                />
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-lg bg-[#1F4E3D] text-white text-sm font-medium hover:opacity-95"
                >
                    Catat Cepat
                </button>
            </form>

            @if(($preview['amount'] ?? 0) > 0)
                <div class="flex flex-wrap gap-4 text-xs text-[#64646B] pt-1">
                    <span>Deskripsi: <strong class="text-[#18181B]">{{ $preview['description'] }}</strong></span>
                    <span>Nominal: <strong class="text-[#18181B] tabular-nums">Rp{{ number_format($preview['amount'], 0, ',', '.') }}</strong></span>
                    @if($preview['is_split'])
                        <span class="text-[#B45309]">Split /{{ $preview['split_count'] }} (sisanya jadi piutang)</span>
                    @endif
                </div>
            @endif
        </div>

        {{-- Dompet Terpisah & Kantong Virtual (Tanpa Smoother) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-4">
                <div class="space-y-2">
                    <h2 class="text-sm font-semibold">Dompet Pribadi</h2>
                    @foreach(($personalWallets ?? $wallets) as $w)
                        <div class="flex items-center justify-between text-sm border-b border-[#E5E2DC]/70 pb-2">
                            <span>{{ $w->name }} <span class="text-xs text-[#64646B]">({{ $w->slug }})</span></span>
                            <span class="tabular-nums font-medium">Rp{{ number_format($w->balance, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                @if(isset($orgWallets) && $orgWallets->isNotEmpty())
                    <div class="space-y-2 pt-1">
                        <h2 class="text-sm font-semibold text-[#18181B]">Dompet / Rekening Himpunan</h2>
                        @foreach($orgWallets as $w)
                            <div class="flex items-center justify-between text-sm border-b border-[#E5E2DC]/70 pb-2">
                                <span>{{ $w->name }} <span class="text-xs text-[#64646B]">({{ $w->slug }})</span></span>
                                <span class="tabular-nums font-medium">Rp{{ number_format($w->balance, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form wire:submit="addWallet" class="flex gap-2 pt-2">
                    <input type="text" wire:model="newWalletName" placeholder="Nama dompet (mis. DANA)" class="flex-1 rounded-lg border border-[#E5E2DC] px-3 py-1.5 text-sm" />
                    <input type="number" wire:model="newWalletBalance" placeholder="Saldo" class="w-28 rounded-lg border border-[#E5E2DC] px-3 py-1.5 text-sm tabular-nums" />
                    <button class="px-3 py-1.5 rounded-lg border border-[#18181B] text-xs">Tambah</button>
                </form>
            </div>

            <div class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-3">
                <h2 class="text-sm font-semibold">Kantong Virtual</h2>
                <div class="space-y-2">
                    @foreach($envelopes->where('type', '!=', 'smoother') as $e)
                        <div class="flex items-center justify-between text-sm border-b border-[#E5E2DC]/70 pb-2">
                            <div>
                                <span>{{ $e->name }}</span>
                                <span class="text-xs text-[#64646B]">#{{ $e->tag_slug }}</span>
                                @if($e->is_locked)
                                    <span class="ml-1 text-[11px] px-1.5 py-0.5 rounded bg-[#B45309]/15 text-[#B45309]">Terkunci</span>
                                @endif
                            </div>
                            <span class="tabular-nums font-medium">Rp{{ number_format($e->allocated_amount, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <form wire:submit="addEnvelope" class="grid grid-cols-1 sm:grid-cols-4 gap-2 pt-2">
                    <input type="text" wire:model="newEnvelopeName" placeholder="Nama kantong" class="rounded-lg border border-[#E5E2DC] px-2.5 py-1.5 text-sm" />
                    <select wire:model="newEnvelopeType" class="rounded-lg border border-[#E5E2DC] px-2 py-1.5 text-sm">
                        <option value="personal">Pribadi</option>
                        <option value="organization">Organisasi</option>
                        <option value="savings">Tabungan</option>
                    </select>
                    <input type="number" wire:model="newEnvelopeAllocated" placeholder="Alokasi" class="rounded-lg border border-[#E5E2DC] px-2.5 py-1.5 text-sm tabular-nums" />
                    <button class="rounded-lg border border-[#18181B] text-xs py-1.5">Tambah</button>
                </form>
            </div>
        </div>

        {{-- Analitik Pengeluaran Murni --}}
        <div class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold">Pengeluaran Pribadi Murni</h2>
                <span class="text-xs text-[#64646B]">Tanpa talangan & kas organisasi</span>
            </div>
            <div class="h-60" wire:ignore>
                <canvas id="pureSpendingChart"></canvas>
            </div>
        </div>

        {{-- Riwayat Transaksi --}}
        <div class="bg-white border border-[#E5E2DC] rounded-xl p-5">
            <h2 class="text-sm font-semibold mb-3">Mutasi Terbaru</h2>
            <div class="divide-y divide-[#E5E2DC]/70 text-sm">
                @forelse($transactions as $tx)
                    <div class="py-2.5 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-medium">{{ $tx->description }}</p>
                            <p class="text-xs text-[#64646B]">
                                {{ $tx->wallet?->name }}
                                @if($tx->envelope) · #{{ $tx->envelope->tag_slug }} @endif
                                · {{ $tx->type }}
                            </p>
                        </div>
                        <span class="tabular-nums font-medium {{ in_array($tx->type, ['income', 'receivable_paid']) ? 'text-[#1F4E3D]' : 'text-[#18181B]' }}">
                            {{ in_array($tx->type, ['income', 'receivable_paid']) ? '+' : '-' }}Rp{{ number_format($tx->amount, 0, ',', '.') }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-[#64646B]">Belum ada transaksi.</p>
                @endforelse
            </div>
        </div>

        {{-- Slide-Over Drawer: Form Transaksi Biasa --}}
        @if($showManualForm)
            <div class="fixed inset-0 z-50 flex justify-end bg-black/25">
                <div class="w-full max-w-md bg-[#F7F6F2] h-full p-6 border-l border-[#E5E2DC] overflow-y-auto space-y-4">
                    <div class="flex items-center justify-between border-b border-[#E5E2DC] pb-3">
                        <div>
                            <p class="text-[11px] uppercase tracking-widest text-[#64646B]">Input Manual</p>
                            <h2 class="text-base font-semibold">Form Transaksi Biasa</h2>
                        </div>
                        <button
                            type="button"
                            wire:click="$set('showManualForm', false)"
                            class="text-sm text-[#64646B] hover:text-[#18181B]"
                        >
                            Tutup
                        </button>
                    </div>

                    <form wire:submit="saveManualTransaction" class="space-y-3">
                        <div>
                            <label class="text-xs text-[#64646B]">Jenis Transaksi</label>
                            <select wire:model.live="manualType" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm">
                                <option value="expense">Pengeluaran</option>
                                <option value="income">Pemasukan</option>
                                <option value="transfer">Transfer Dompet</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-xs text-[#64646B]">Dompet Sumber</label>
                            <select wire:model="manualWalletId" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm">
                                @foreach($wallets as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if($manualType === 'transfer')
                            <div>
                                <label class="text-xs text-[#64646B]">Dompet Tujuan</label>
                                <select wire:model="toWalletId" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm">
                                    <option value="">Dompet tujuan...</option>
                                    @foreach($wallets as $w)
                                        <option value="{{ $w->id }}">{{ $w->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div>
                                <label class="text-xs text-[#64646B]">Kantong Virtual</label>
                                <select wire:model="manualEnvelopeId" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm">
                                    <option value="">Tanpa kantong</option>
                                    @foreach($envelopes->where('type', '!=', 'smoother') as $e)
                                        <option value="{{ $e->id }}">{{ $e->name }} (#{{ $e->tag_slug }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label class="text-xs text-[#64646B]">Nominal (Rp)</label>
                            <input type="number" wire:model="manualAmount" placeholder="Nominal (Rp)" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm tabular-nums" />
                        </div>

                        <div>
                            <label class="text-xs text-[#64646B]">Keterangan</label>
                            <input type="text" wire:model="manualDescription" placeholder="Keterangan" class="mt-1 w-full rounded-lg border border-[#E5E2DC] bg-white px-3 py-2 text-sm" />
                        </div>

                        <div class="pt-2 flex justify-end gap-2">
                            <button
                                type="button"
                                wire:click="$set('showManualForm', false)"
                                class="px-4 py-2 rounded-lg border border-[#E5E2DC] bg-white text-sm"
                            >
                                Batal
                            </button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-[#18181B] text-white text-sm">
                                Simpan Transaksi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (() => {
        let sakuinChartInstance = null;

        function renderSakuinChart(labels, values) {
            const canvas = document.getElementById('pureSpendingChart');
            if (!canvas || typeof Chart === 'undefined') return;

            const safeLabels = Array.isArray(labels) && labels.length ? labels : ['Belum ada data'];
            const safeValues = Array.isArray(values) && values.length ? values : [1];

            if (sakuinChartInstance) {
                sakuinChartInstance.destroy();
            }

            sakuinChartInstance = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: safeLabels,
                    datasets: [{
                        data: safeValues,
                        backgroundColor: ['#1F4E3D', '#B45309', '#3F6212', '#52525B', '#A16207'],
                        borderWidth: 1,
                        borderColor: '#FFFFFF'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right' }
                    }
                }
            });
        }

        const initialLabels = @json($chartLabels ?? []);
        const initialValues = @json($chartValues ?? []);

        document.addEventListener('DOMContentLoaded', () => renderSakuinChart(initialLabels, initialValues));
        document.addEventListener('livewire:navigated', () => renderSakuinChart(initialLabels, initialValues));
    })();
</script>
@endpush