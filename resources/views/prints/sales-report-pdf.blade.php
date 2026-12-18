<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 4px 0; }
        .subtitle { color: #64748b; font-size: 10px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; }
        .center { text-align: center; }
        .summary-grid { width: 100%; margin-bottom: 14px; }
        .summary-grid td { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>{{ $setting->store_name }} - Laporan Penjualan</h1>
    <div class="subtitle">Periode: {{ $start->format('d/m/Y') }} s/d {{ $end->format('d/m/Y') }}</div>

    <table class="summary-grid">
        <tr>
            <td><strong>Total Omzet</strong><br>Rp {{ number_format($report['total_omzet'], 0, ',', '.') }}</td>
            <td><strong>Penjualan Bersih</strong><br>Rp {{ number_format($report['net_sales'], 0, ',', '.') }}</td>
            <td><strong>Estimasi Laba Kotor</strong><br>Rp {{ number_format($report['gross_profit'], 0, ',', '.') }}</td>
            <td><strong>Transaksi</strong><br>{{ $report['total_transactions'] }}</td>
            <td><strong>Item Terjual</strong><br>{{ $report['total_items_sold'] }}</td>
        </tr>
    </table>

    <h3>Produk Terlaris</h3>
    <table>
        <thead>
            <tr>
                <th>Nama Produk</th>
                <th>SKU</th>
                <th class="center">Qty</th>
                <th class="right">Pendapatan</th>
                <th class="right">Estimasi Laba Kotor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($report['top_products'] as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku ?: '-' }}</td>
                    <td class="center">{{ $item->total_qty }}</td>
                    <td class="right">Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($item->est_profit, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center">Tidak ada data produk terjual.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
