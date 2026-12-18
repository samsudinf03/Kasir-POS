<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk {{ $transaction->invoice_number }}</title>
    @php
        $paperWidth = $size === '80mm' ? '80mm' : '58mm';
    @endphp
    <style>
        @page {
            size: {{ $paperWidth }} auto;
            margin: 2mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: {{ $size === '80mm' ? '12px' : '11px' }};
            line-height: 1.35;
            color: #111827;
            background: #f1f5f9;
            margin: 0;
            padding: 16px;
        }
        .toolbar {
            max-width: {{ $paperWidth }};
            margin: 0 auto 12px auto;
            display: flex;
            gap: 6px;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .btn {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #1e293b;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #4f46e5;
            border-color: #4f46e5;
            color: #fff;
        }
        .receipt {
            width: {{ $paperWidth }};
            max-width: 100%;
            margin: 0 auto;
            background: #fff;
            padding: 10px;
            border: 1px dashed #cbd5e1;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .divider {
            border-top: 1px dashed #475569;
            margin: 6px 0;
        }
        .row {
            display: flex;
            justify-content: space-between;
            gap: 6px;
        }
        .item {
            margin-bottom: 4px;
        }
        .item-name {
            font-weight: bold;
            word-break: break-word;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .toolbar {
                display: none !important;
            }
            .receipt {
                border: none;
                padding: 0;
                width: {{ $paperWidth }};
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('transactions.receipt', ['transaction' => $transaction->id, 'size' => '58mm']) }}" class="btn {{ $size === '58mm' ? 'btn-primary' : '' }}">58 mm</a>
        <a href="{{ route('transactions.receipt', ['transaction' => $transaction->id, 'size' => '80mm']) }}" class="btn {{ $size === '80mm' ? 'btn-primary' : '' }}">80 mm</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak</button>
    </div>

    <div class="receipt">
        <div class="center">
            <div class="bold" style="font-size: 14px;">{{ $setting->store_name }}</div>
            @if($setting->store_address)
                <div>{{ $setting->store_address }}</div>
            @endif
            @if($setting->store_phone)
                <div>Telp: {{ $setting->store_phone }}</div>
            @endif
        </div>

        <div class="divider"></div>

        <div class="row"><span>No. Invoice</span><span class="bold">{{ $transaction->invoice_number }}</span></div>
        <div class="row"><span>Tanggal</span><span>{{ $transaction->transaction_date?->format('d/m/Y H:i') }}</span></div>
        <div class="row"><span>Kasir</span><span>{{ $transaction->user?->name ?? '-' }}</span></div>
        <div class="row"><span>Metode</span><span>{{ $transaction->payment_method->label() }}</span></div>

        @if($transaction->status->value === 'cancelled')
            <div class="center bold" style="margin-top: 4px; border: 1px solid #000; padding: 2px;">
                *** DIBATALKAN ***
            </div>
        @endif

        <div class="divider"></div>

        @foreach($transaction->details as $detail)
            <div class="item">
                <div class="item-name">{{ $detail->product_name }}</div>
                <div class="row">
                    <span>{{ $detail->quantity }} x Rp {{ number_format($detail->price_at_sale, 0, ',', '.') }}</span>
                    <span>Rp {{ number_format($detail->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach

        <div class="divider"></div>

        <div class="row"><span>Subtotal</span><span>Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</span></div>
        @if($transaction->discount > 0)
            <div class="row"><span>Diskon</span><span>- Rp {{ number_format($transaction->discount, 0, ',', '.') }}</span></div>
        @endif
        @if($transaction->tax > 0)
            <div class="row"><span>Pajak</span><span>Rp {{ number_format($transaction->tax, 0, ',', '.') }}</span></div>
        @endif
        <div class="row bold" style="font-size: 13px; margin-top: 3px;">
            <span>TOTAL</span>
            <span>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span>
        </div>
        <div class="row"><span>Bayar</span><span>Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</span></div>
        <div class="row"><span>Kembali</span><span>Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</span></div>

        <div class="divider"></div>

        <div class="center" style="margin-top: 6px;">
            <div>{{ $setting->receipt_footer ?: 'Terima kasih telah berbelanja!' }}</div>
        </div>
    </div>
</body>
</html>
