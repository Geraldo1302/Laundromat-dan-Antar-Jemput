<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex">
    <title>Laporan WashGo</title>
    @vite('resources/js/app.js')
    <style>
        :root { color-scheme: light; }
        body { font: 12px/1.45 system-ui, sans-serif; color: #0f172a; margin: 24px; }
        h1 { margin: 0 0 4px; font-size: 20px; } .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; } th { background: #f1f5f9; }
        .r { text-align: right; } tfoot td { font-weight: 700; background: #f8fafc; }
        button { margin-bottom: 12px; padding: 8px 14px; border: 0; border-radius: 8px; background: #0891b2; color: #fff; font-weight: 700; cursor: pointer; }
        @media print { button { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <button type="button" data-print>Cetak</button>
    <h1>Laporan Transaksi WashGo</h1>
    <p class="muted">Periode: {{ $filters['from'] ?? 'awal' }} s/d {{ $filters['to'] ?? 'sekarang' }} · dicetak {{ now()->translatedFormat('d M Y H:i') }}</p>
    <table>
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th>Layanan</th><th>Status</th><th>Bayar</th><th class="r">Total (Rp)</th></tr></thead>
        <tbody>
        @foreach ($orders as $o)
            <tr><td>{{ $o->order_code }}</td><td>{{ $o->created_at->format('d/m/Y') }}</td><td>{{ $o->customer->name }}</td>
                <td>{{ $o->items->map(fn ($i) => $i->service->name)->implode(', ') }}</td><td>{{ $o->status->label() }}</td>
                <td>{{ $o->payment_status->label() }}</td><td class="r">{{ number_format($o->total_price, 0, ',', '.') }}</td></tr>
        @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="6">Omzet (lunas, {{ $totals['paid'] }} order)</td><td class="r">{{ number_format($totals['revenue'], 0, ',', '.') }}</td></tr>
            <tr><td colspan="6">Belum dibayar</td><td class="r">{{ number_format($totals['outstanding'], 0, ',', '.') }}</td></tr>
        </tfoot>
    </table>
</body>
</html>
