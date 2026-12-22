<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $bill->title }} — Magic Link Sakuin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#F7F6F2] text-[#18181B] antialiased">
    <div class="max-w-3xl mx-auto px-4 py-10 space-y-6">
        <div class="bg-white border border-[#E5E2DC] rounded-xl p-6 space-y-2">
            <p class="text-xs uppercase tracking-widest text-[#64646B]">Tagihan Patungan Publik</p>
            <h1 class="text-2xl font-semibold">{{ $bill->title }}</h1>
            <p class="text-sm text-[#64646B]">
                Dibayar dulu oleh <strong>{{ $bill->paidByMember?->name ?? $bill->user->name }}</strong>
                · Status: <span class="font-medium text-[#1F4E3D]">{{ strtoupper($bill->status) }}</span>
            </p>
            @if(is_array($bill->user->payment_info))
                <div class="pt-3 flex flex-wrap gap-2 text-xs">
                    @foreach($bill->user->payment_info as $channel => $account)
                        <span class="px-2.5 py-1 rounded bg-[#F7F6F2] border border-[#E5E2DC]">
                            {{ strtoupper($channel) }}: <strong>{{ $account }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        @if(session('status'))
            <div class="rounded-lg border border-[#1F4E3D]/30 bg-[#1F4E3D]/10 px-4 py-3 text-sm text-[#1F4E3D]">
                {{ session('status') }}
            </div>
        @endif

        <div class="bg-white border border-[#E5E2DC] rounded-xl divide-y divide-[#E5E2DC]">
            @foreach($bill->items as $item)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="font-medium text-sm">{{ $item->item_name }} <span class="text-[#64646B]">({{ $item->member?->name }})</span></p>
                        <p class="text-sm font-semibold tabular-nums text-[#1F4E3D]">
                            Rp{{ number_format($item->final_share, 0, ',', '.') }}
                        </p>
                    </div>

                    @if($item->is_paid)
                        <span class="text-xs px-3 py-1.5 rounded-lg bg-[#1F4E3D]/15 text-[#1F4E3D] font-medium">
                            Lunas
                        </span>
                    @else
                        <form action="{{ route('split.public.pay', [$bill->public_token, $item->id]) }}" method="POST" enctype="multipart/form-data" class="flex items-center gap-2">
                            @csrf
                            <input type="file" name="proof" accept="image/*" class="text-xs w-44" />
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#18181B] text-white text-xs">
                                Tandai Lunas
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>