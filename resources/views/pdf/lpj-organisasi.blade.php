<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>LPJ Organisasi — Sakuin</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181B; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .meta { color: #64646B; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #E5E2DC; padding: 6px 8px; text-align: left; }
        th { background: #F7F6F2; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
    </style>
</head>
<body>
    <h1>Laporan Pertanggungjawaban (LPJ) Organisasi</h1>
    <div class="meta">Penanggung jawab: {{ $user->name }} · Dicetak: {{ now()->format('d M Y H:i') }}</div>

    <p><strong>Total Pemasukan:</strong> Rp{{ number_format($totalIncome, 0, ',', '.') }}<br>
    <strong>Total Pengeluaran:</strong> Rp{{ number_format($totalExpense, 0, ',', '.') }}<br>
    <strong>Saldo Bersih:</strong> Rp{{ number_format($totalIncome - $totalExpense, 0, ',', '.') }}</p>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kantong</th>
                <th>Uraian</th>
                <th>Jenis</th>
                <th class="num">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
                <tr>
                    <td>{{ $tx->transaction_date?->format('d/m/Y') }}</td>
                    <td>{{ $tx->envelope?->name ?? '-' }}</td>
                    <td>{{ $tx->description }}</td>
                    <td>{{ $tx->type }}</td>
                    <td class="num">Rp{{ number_format($tx->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada mutasi organisasi.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>