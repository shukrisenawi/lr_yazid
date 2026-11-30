<!DOCTYPE html>
<html lang="ms">
<head><meta charset="utf-8"><title>Invois {{ $invoice->reference }}</title></head>
<body>
@php
    $snapshot = $invoice->snapshot;
    $money = fn ($sen) => 'RM '.number_format($sen / 100, 2);
@endphp
<h1>Invois / Invoice {{ $invoice->reference }}</h1>
<p>{{ $invoice->issued_at->format('d/m/Y') }}</p>
<h2>{{ $snapshot['seller']['seller_name'] }}</h2>
<p style="white-space: pre-line">{{ $snapshot['seller']['seller_address'] }}</p>
<p>{{ $snapshot['seller']['seller_email'] }}<br>{{ $snapshot['seller']['registration_number'] ?? '' }}</p>
<h2>Pelanggan / Customer</h2>
<p>{{ $snapshot['buyer']['customer_name'] }}<br>{{ $snapshot['buyer']['customer_email'] }}</p>
<p>Pesanan / Order: {{ $snapshot['order_reference'] }}</p>
<p>Bayaran / Payment: {{ $snapshot['payment_reference'] }} — {{ $snapshot['paid_at'] }}</p>
@if ($invoice->order->payments()->where('reference', $snapshot['payment_reference'])->where('environment', 'sandbox')->exists())
<p><strong>SANDBOX — Bayaran ujian, bukan bayaran sebenar / Test payment, not a live payment.</strong></p>
@endif
<table border="1" cellpadding="8" cellspacing="0">
<thead><tr><th>Produk / Item</th><th>SKU</th><th>Kuantiti / Quantity</th><th>Harga / Price</th><th>Jumlah / Total</th></tr></thead>
<tbody>
@foreach ($snapshot['items'] as $item)
<tr><td>{{ $item['product_name'] }} {{ $item['variant_name'] ?? '' }}</td><td>{{ $item['sku'] }}</td><td>{{ $item['quantity'] }}</td><td>{{ $money($item['unit_price_sen']) }}</td><td>{{ $money($item['line_total_sen']) }}</td></tr>
@endforeach
</tbody>
</table>
<p>Subtotal: {{ $money($snapshot['subtotal_sen']) }}<br>Penghantaran / Shipping: {{ $money($snapshot['shipping_fee_sen']) }}</p>
<p><strong>Jumlah dibayar / Total paid: {{ $money($snapshot['total_sen']) }}</strong></p>
<p>{{ $snapshot['seller']['footer_note'] ?? '' }}</p>
<p>Invois ini boleh dicetak atau disimpan sebagai PDF melalui pelayar. / Print or save as PDF using your browser.</p>
</body>
</html>
