<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Data Order biMBA Shop</title>
<style>
    @page { margin: 22px 24px 30px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 8pt; color: #111; }
    h1 { font-size: 13pt; margin: 0 0 3px; }
    .sub { color: #555; font-size: 8.5pt; margin-bottom: 8px; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    th { background: #162749; color: #fff; padding: 4px; font-size: 8pt; border: 1px solid #44557a; text-align: left; }
    td { padding: 3px 4px; border: 1px solid #d1d5db; vertical-align: top; word-wrap: break-word; }
    td.r, th.r { text-align: right; }
    td.c, th.c { text-align: center; }
    tr { page-break-inside: avoid; }
    thead { display: table-header-group; }
</style>
</head>
<body>
    <h1>Data Order biMBA Shop</h1>
    <div class="sub">
        Periode order: <b>{{ $periode }}</b><br>
        {{ number_format($total, 0, ',', '.') }} baris &middot; total qty (tanpa cancelled): <b>{{ number_format($qty, 0, ',', '.') }}</b>
        &middot; dicetak {{ now()->format('d/m/Y H:i') }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:6%">Order ID</th>
                <th style="width:9%">Order Date</th>
                <th style="width:8%">Item SKU</th>
                <th style="width:22%">Item Name</th>
                <th class="r" style="width:7%">Harga</th>
                <th class="c" style="width:4%">Qty</th>
                <th style="width:7%">Status</th>
                <th class="r" style="width:8%">Order Total</th>
                <th class="r" style="width:6%">Ongkir</th>
                <th style="width:9%">Payment</th>
                <th style="width:14%">Billing Name</th>
            </tr>
        </thead>
        <tbody>
            @forelse($baris as $o)
                <tr>
                    <td>{{ $o->order_id }}</td>
                    <td>{{ $o->order_date ? $o->order_date->format('d/m/Y H:i') : '-' }}</td>
                    <td>{{ $o->item_sku }}</td>
                    <td>{{ $o->item_name }}</td>
                    <td class="r">{{ number_format((float) $o->item_price, 0, ',', '.') }}</td>
                    <td class="c">{{ (int) $o->item_qty }}</td>
                    <td>{{ $o->status ?: 'Pending' }}</td>
                    <td class="r">{{ number_format((float) $o->order_total, 0, ',', '.') }}</td>
                    <td class="r">{{ number_format((float) $o->ship_total, 0, ',', '.') }}</td>
                    <td>{{ $o->payment_method }}</td>
                    <td>{{ trim($o->billing_first_name . ' ' . $o->billing_last_name) }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center;padding:14px;color:#777">Tidak ada data pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
