<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Nota {{ $order->order_code }} · WashGo</title>
    @vite('resources/js/app.js')
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; font: 14px/1.5 'Plus Jakarta Sans', system-ui, sans-serif; color: #0f172a; }
        .sheet { max-width: 640px; margin: 24px auto; background: #fff; border-radius: 16px; padding: 32px; box-shadow: 0 10px 40px rgb(15 23 42 / .12); }
        .head { display: flex; justify-content: space-between; gap: 16px; border-bottom: 2px dashed #cbd5e1; padding-bottom: 16px; }
        h1 { margin: 0; font-size: 22px; letter-spacing: -.02em; } h1 span { color: #0891b2; }
        .muted { color: #64748b; } .mono { font-family: ui-monospace, monospace; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th { text-align: left; font-size: 11px; text-transform: uppercase; color: #64748b; padding: 8px 0; border-bottom: 1px solid #e2e8f0; }
        td { padding: 8px 0; border-bottom: 1px solid #f1f5f9; } .r { text-align: right; }
        .total td { font-weight: 800; font-size: 16px; border-bottom: 0; padding-top: 14px; }
        .stamp { display: inline-block; border: 2px solid; border-radius: 8px; padding: 2px 10px; font-weight: 800; letter-spacing: .08em; transform: rotate(-4deg); }
        .paid { color: #059669; } .unpaid { color: #d97706; }
        .actions { max-width: 640px; margin: 0 auto 24px; display: flex; gap: 8px; justify-content: flex-end; }
        button { background: #0891b2; color: #fff; border: 0; border-radius: 10px; padding: 10px 16px; font-weight: 700; cursor: pointer; }
        @media print { body { background: #fff; } .sheet { box-shadow: none; margin: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" data-print>Cetak Nota</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                <h1>Wash<span>Go</span></h1>
                <div class="muted">{{ \App\Models\Setting::read('business_address') }}<br>{{ \App\Models\Setting::read('business_phone') }}</div>
            </div>
            <div class="r">
                <div class="muted">NOTA DIGITAL</div>
                <div class="mono" style="font-weight:800;font-size:16px">{{ $order->order_code }}</div>
                <div class="muted">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</div>
            </div>
        </div>

        <p style="margin:16px 0 0"><span class="muted">Pelanggan</span><br><strong>{{ $order->customer->name }}</strong> · {{ $order->customer->phone }}<br>{{ $order->pickup_address }}</p>

        <table>
            <thead><tr><th>Layanan</th><th>Jumlah</th><th class="r">Harga</th><th class="r">Subtotal</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->service->name }}</td>
                        <td>{{ $item->quantityLabel() }}</td>
                        <td class="r">@rupiah($item->price_per_unit)</td>
                        <td class="r">@rupiah($item->subtotal)</td>
                    </tr>
                @endforeach
                <tr><td colspan="3">Ongkos antar-jemput{{ $order->zoneLabel() ? ' ('.$order->zoneLabel().($order->distance_km !== null ? ', '.number_format((float) $order->distance_km, 1, ',', '.').' km' : '').')' : '' }}</td><td class="r">@rupiah($order->delivery_fee)</td></tr>
                <tr class="total"><td colspan="3">TOTAL</td><td class="r">@rupiah($order->total_price)</td></tr>
            </tbody>
        </table>

        <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center">
            <div class="muted">Metode: {{ $order->payment_method->label() }}<br>Status: {{ $order->status->label() }}</div>
            <span class="stamp {{ $order->isPaid() ? 'paid' : 'unpaid' }}">{{ $order->isPaid() ? 'LUNAS' : 'BELUM LUNAS' }}</span>
        </div>
        @if ($order->paid_at)<p class="muted" style="margin-bottom:0">Dibayar: {{ $order->paid_at->translatedFormat('d M Y, H:i') }}</p>@endif
        <p class="muted" style="text-align:center;margin-top:24px;font-size:12px">Terima kasih telah mempercayakan cucian Anda kepada WashGo </p>
    </div>
</body>
</html>
