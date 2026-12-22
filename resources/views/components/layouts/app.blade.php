<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Sakuin — Keuangan Mahasiswa' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>
<body class="bg-[#F7F6F2] text-[#18181B] antialiased selection:bg-[#1F4E3D]/15 selection:text-[#1F4E3D]">
    <header class="border-b border-[#E5E2DC] bg-[#F7F6F2]">
        <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="font-semibold tracking-tight text-base flex items-center gap-2">
                <span class="inline-block w-2.5 h-2.5 rounded-full bg-[#1F4E3D]"></span>
                <span>Sakuin</span>
            </a>

            <nav class="flex items-center gap-4 text-sm text-[#64646B]">
                <a href="{{ route('dashboard') }}" class="hover:text-[#18181B] transition">Dashboard</a>
                @if (Route::has('split.editor'))
                    <a href="{{ route('split.editor') }}" class="hover:text-[#18181B] transition">Split-Bill</a>
                @endif
                @if (Route::has('reports.lpj'))
                    <a href="{{ route('reports.lpj') }}" class="hover:text-[#18181B] transition">Unduh LPJ PDF</a>
                @endif
            </nav>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    @livewireScripts
    @stack('scripts')
</body>
</html>