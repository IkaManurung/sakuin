<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[#E5E2DC] pb-4">
        <div>
            <p class="text-xs uppercase tracking-widest text-[#64646B]">Smart Split-Bill</p>
            <h1 class="text-2xl font-semibold tracking-tight">Kalkulator Patungan Proporsional</h1>
        </div>
        @if($bill)
            <a
                href="{{ route('split.public', $bill->public_token) }}"
                target="_blank"
                class="px-3.5 py-2 rounded-lg bg-[#1F4E3D] text-white text-sm"
            >
                Buka Magic Link
            </a>
        @endif
    </div>

    @if($flashMessage)
        <div class="rounded-lg border border-[#1F4E3D]/30 bg-[#1F4E3D]/10 px-4 py-2.5 text-sm text-[#1F4E3D]">
            {{ $flashMessage }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-5">
            {{-- Meta & Biaya Tambahan --}}
            <form wire:submit="saveBillMeta" class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs text-[#64646B]">Judul Tagihan</label>
                        <input type="text" wire:model="title" class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="text-xs text-[#64646B]">Dibayar Dulu Oleh</label>
                        <input
                            type="text"
                            wire:model="paidByName"
                            list="split-members-list"
                            placeholder="Ketik nama (mis. Raka, Budi, Sinta)"
                            class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm"
                        />
                        <datalist id="split-members-list">
                            @foreach($members as $m)
                                <option value="{{ $m->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="text-xs text-[#64646B]">Pajak (Rp)</label>
                        <input type="number" wire:model="taxAmount" class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm tabular-nums" />
                    </div>
                    <div>
                        <label class="text-xs text-[#64646B]">Servis (Rp)</label>
                        <input type="number" wire:model="serviceFee" class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm tabular-nums" />
                    </div>
                    <div>
                        <label class="text-xs text-[#64646B]">Ongkir (Rp)</label>
                        <input type="number" wire:model="deliveryFee" class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm tabular-nums" />
                    </div>
                    <div>
                        <label class="text-xs text-[#64646B]">Diskon (Rp)</label>
                        <input type="number" wire:model="discountAmount" class="mt-1 w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm tabular-nums" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#18181B] text-white text-sm">
                        Simpan & Hitung Ulang
                    </button>
                </div>
            </form>

            {{-- Tambah Item --}}
            <form wire:submit="addItem" class="bg-white border border-[#E5E2DC] rounded-xl p-5 grid grid-cols-1 sm:grid-cols-4 gap-3">
                <select wire:model="itemMemberId" class="rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm">
                    @foreach($members as $m)
                        <option value="{{ $m->id }}">{{ $m->name }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model="itemName" placeholder="Nama item (mis. Nasi Goreng)" class="rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm" />
                <input type="number" wire:model="itemBasePrice" placeholder="Harga dasar" class="rounded-lg border border-[#E5E2DC] px-3 py-2 text-sm tabular-nums" />
                <button type="submit" class="rounded-lg bg-[#1F4E3D] text-white text-sm py-2">+ Item</button>
            </form>

            {{-- Daftar Item --}}
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-5">
                <h2 class="text-sm font-semibold mb-3">Rincian Item Proporsional</h2>
                <div class="divide-y divide-[#E5E2DC]/70 text-sm">
                    @forelse($bill?->items ?? [] as $item)
                        <div class="py-2.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-medium">{{ $item->item_name }} <span class="text-xs text-[#64646B]">— {{ $item->member?->name }}</span></p>
                                <p class="text-xs text-[#64646B] tabular-nums">
                                    Dasar Rp{{ number_format($item->base_price, 0, ',', '.') }}
                                    · +Ekstra Rp{{ number_format($item->proportional_extra, 0, ',', '.') }}
                                    · -Diskon Rp{{ number_format($item->proportional_discount, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-semibold tabular-nums">Rp{{ number_format($item->final_share, 0, ',', '.') }}</span>
                                <button wire:click="removeItem({{ $item->id }})" class="text-xs text-[#B45309] hover:underline">Hapus</button>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#64646B]">Belum ada item patungan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan, Anggota & Simplifikasi --}}
        <div class="space-y-5">
            <div class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-2 text-sm">
                <h2 class="font-semibold">Ringkasan Tagihan</h2>
                <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums">Rp{{ number_format($bill?->subtotal ?? 0, 0, ',', '.') }}</span></div>
                <div class="flex justify-between font-semibold border-t border-[#E5E2DC] pt-2">
                    <span>Grand Total</span>
                    <span class="tabular-nums text-[#1F4E3D]">Rp{{ number_format($bill?->grand_total ?? 0, 0, ',', '.') }}</span>
                </div>

                <div class="pt-3 space-y-2">
                    <select wire:model="walletId" class="w-full rounded-lg border border-[#E5E2DC] px-3 py-2 text-xs">
                        @foreach($wallets as $w)
                            <option value="{{ $w->id }}">Dompet piutang: {{ $w->name }}</option>
                        @endforeach
                    </select>
                    <button
                        type="button"
                        wire:click="syncToReceivables"
                        class="w-full py-2 rounded-lg border border-[#18181B] text-xs font-medium hover:bg-[#F7F6F2]"
                    >
                        Sinkronkan ke Piutang Talangan
                    </button>
                </div>
            </div>

            <div class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-3 text-sm">
                <h2 class="font-semibold">Penyelesaian Utang (Simplified)</h2>
                @forelse($settlements as $s)
                    <div class="flex justify-between border-b border-[#E5E2DC]/70 pb-2">
                        <span><strong>{{ $memberNames[$s['from']] ?? '?' }}</strong> → <strong>{{ $memberNames[$s['to']] ?? '?' }}</strong></span>
                        <span class="tabular-nums font-medium">Rp{{ number_format($s['amount'], 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-[#64646B]">Belum ada selisih tagihan.</p>
                @endforelse
            </div>

            <form wire:submit="addMember" class="bg-white border border-[#E5E2DC] rounded-xl p-5 space-y-2">
                <h2 class="text-sm font-semibold">Tambah Anggota Grup</h2>
                <input type="text" wire:model="newMemberName" placeholder="Nama teman" class="w-full rounded-lg border border-[#E5E2DC] px-3 py-1.5 text-sm" />
                <input type="text" wire:model="newMemberWa" placeholder="No. WA (opsional)" class="w-full rounded-lg border border-[#E5E2DC] px-3 py-1.5 text-sm" />
                <button type="submit" class="w-full py-1.5 rounded-lg border border-[#18181B] text-xs">Tambah Anggota</button>
            </form>
        </div>
    </div>
</div>