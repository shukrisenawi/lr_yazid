<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invois {{ $invoice->reference }}</title>
    <style>
        @media only screen and (max-width: 600px) {
            .email-padding { padding: 20px 12px !important; }
            .document-padding { padding: 24px 16px !important; }
            .stack { display: block !important; width: 100% !important; box-sizing: border-box; text-align: left !important; }
            .invoice-heading { padding-top: 20px !important; }
            .items th, .items td { padding: 8px 5px !important; font-size: 11px !important; }
        }
        @media print {
            @page { size: A4; margin: 12mm; }
            body, .email-background { background: white !important; }
            .email-padding, .document-padding { padding: 0 !important; }
            .email-action { display: none !important; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#f1f3f2; color:#27332e; font-family:Arial,Helvetica,sans-serif; font-size:13px; line-height:1.7;">
@php
    $snapshot = $invoice->snapshot;
    $money = fn ($sen) => 'RM '.number_format($sen / 100, 2);
    $date = fn ($value) => \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Kuala_Lumpur')->format('d M Y, g:i a');
    $border = '1px solid #ccd5d0';
@endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="email-background" style="background-color:#f1f3f2;">
<tr><td class="email-padding" align="center" style="padding:36px 16px;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:720px;">
        <tr><td class="document-padding" style="background-color:#ffffff; border:{{ $border }}; border-top:5px solid #243c35; padding:36px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:2px solid #243c35;">
                <tr>
                    <td class="stack" width="55%" valign="top" style="padding-bottom:24px;">
                        <p style="margin:0 0 8px; color:#56665e; font-size:10px; letter-spacing:1px; text-transform:uppercase;">Issued by / Dikeluarkan oleh</p>
                        <h2 style="margin:0 0 8px; color:#243c35; font-size:22px;">{{ $snapshot['seller']['seller_name'] }}</h2>
                        <p style="margin:0; white-space:pre-line;">{{ $snapshot['seller']['seller_address'] }}</p>
                        <p style="margin:6px 0 0;">{{ $snapshot['seller']['seller_email'] }}</p>
                        @if (! empty($snapshot['seller']['registration_number']))
                            <p style="margin:4px 0 0;">Reg. {{ $snapshot['seller']['registration_number'] }}</p>
                        @endif
                    </td>
                    <td class="stack invoice-heading" width="45%" valign="top" align="right" style="padding-bottom:24px;">
                        <h1 style="margin:0; color:#243c35; font-size:30px; letter-spacing:3px;">INVOICE</h1>
                        <p style="margin:8px 0 4px; font-weight:bold;">{{ $invoice->reference }}</p>
                        <p style="margin:0; font-size:12px;">Issued / Tarikh: {{ $date($invoice->issued_at) }}</p>
                    </td>
                </tr>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px; border:{{ $border }};">
                <tr>
                    <td class="stack" width="50%" valign="top" style="padding:16px; border-right:{{ $border }};">
                        <h2 style="margin:0 0 10px; color:#56665e; font-size:10px; letter-spacing:1px; text-transform:uppercase;">Bill to / Pelanggan</h2>
                        <p style="margin:0; font-weight:bold; font-size:14px;">{{ $snapshot['buyer']['customer_name'] }}</p>
                        <p style="margin:0; overflow-wrap:anywhere;">{{ $snapshot['buyer']['customer_email'] }}</p>
                        <p style="margin:0;">{{ $snapshot['buyer']['customer_phone'] ?? '' }}</p>
                        @if ($address = $snapshot['buyer']['shipping_address'] ?? null)
                            <p style="margin:8px 0 0;">
                                {{ $address['line1'] ?? '' }}<br>
                                @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                                {{ implode(', ', array_filter([$address['postcode'] ?? null, $address['city'] ?? null, $address['state'] ?? null])) }}<br>
                                {{ $address['country_code'] ?? '' }}
                            </p>
                        @endif
                    </td>
                    <td class="stack" width="50%" valign="top" style="padding:16px;">
                        <p style="margin:0; font-size:10px; color:#56665e;">Order reference / Pesanan</p>
                        <p style="margin:0 0 8px; font-weight:bold; overflow-wrap:anywhere;">{{ $snapshot['order_reference'] }}</p>
                        <p style="margin:0; font-size:10px; color:#56665e;">Payment reference / Bayaran</p>
                        <p style="margin:0 0 8px; overflow-wrap:anywhere;">{{ $snapshot['payment_reference'] }}</p>
                        <p style="margin:0; font-size:10px; color:#56665e;">Payment date / Tarikh bayaran (MYT)</p>
                        <p style="margin:0;">{{ $date($snapshot['paid_at']) }}</p>
                        <p style="margin:8px 0 0;">Currency: {{ $snapshot['currency'] }}</p>
                    </td>
                </tr>
            </table>

            @if ($invoice->order->payments()->where('reference', $snapshot['payment_reference'])->where('environment', 'sandbox')->exists())
                <p style="margin:20px 0 0; padding:12px; border:1px solid #b99d55; background-color:#fff8e5; color:#66501c; font-size:12px;"><strong>SANDBOX — Bayaran ujian, bukan bayaran sebenar / Test payment, not a live payment.</strong></p>
            @endif

            <table class="items" width="100%" cellpadding="10" cellspacing="0" style="margin-top:24px; border-collapse:collapse; font-size:12px;">
                <thead>
                    <tr style="background-color:#edf2ef; color:#243c35;">
                        <th scope="col" align="left" style="border:{{ $border }};">Items / Butiran</th>
                        <th scope="col" align="right" style="border:{{ $border }};">Qty</th>
                        <th scope="col" align="right" style="border:{{ $border }};">Unit price</th>
                        <th scope="col" align="right" style="border:{{ $border }};">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($snapshot['items'] as $item)
                        <tr>
                            <td valign="top" style="border:{{ $border }};">
                                <strong>{{ $item['product_name'] }}</strong>
                                <p style="margin:4px 0 0; font-size:10px; color:#56665e;">{{ implode(' · ', array_filter([$item['variant_name'] ?? null, $item['sku']])) }}</p>
                            </td>
                            <td valign="top" align="right" style="border:{{ $border }};">{{ $item['quantity'] }}</td>
                            <td valign="top" align="right" style="border:{{ $border }}; white-space:nowrap;">{{ $money($item['unit_price_sen']) }}</td>
                            <td valign="top" align="right" style="border:{{ $border }}; white-space:nowrap;">{{ $money($item['line_total_sen']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;">
                <tr>
                    <td class="stack" width="48%" valign="top" style="padding-right:20px; color:#56665e; font-size:11px;">
                        <h2 style="margin:0 0 10px; font-size:10px; letter-spacing:1px; text-transform:uppercase;">Notes / Catatan</h2>
                        @if (! empty($snapshot['seller']['footer_note']))
                            <p style="margin:0 0 8px; white-space:pre-line;">{{ $snapshot['seller']['footer_note'] }}</p>
                        @endif
                        <p style="margin:0;">Please retain this invoice for your records.</p>
                    </td>
                    <td class="stack" width="52%" valign="top">
                        <table role="presentation" width="100%" cellpadding="10" cellspacing="0" style="border:{{ $border }}; font-size:12px;">
                            <tr><td>Subtotal</td><td align="right" style="white-space:nowrap;">{{ $money($snapshot['subtotal_sen']) }}</td></tr>
                            <tr><td>Shipping / Penghantaran</td><td align="right" style="white-space:nowrap;">{{ $money($snapshot['shipping_fee_sen']) }}</td></tr>
                            <tr style="background-color:#edf2ef; color:#243c35; font-weight:bold;">
                                <td style="border-top:2px solid #243c35;">Total paid / Jumlah dibayar<br><span style="font-size:10px;">{{ $snapshot['currency'] }}</span></td>
                                <td align="right" style="border-top:2px solid #243c35; font-size:18px; white-space:nowrap;">{{ $money($snapshot['total_sen']) }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <div style="margin-top:32px; padding-top:18px; border-top:{{ $border }}; font-size:10px; color:#56665e;">
                <p style="margin:0 0 6px; color:#243c35; font-weight:bold;">Thank you for your order. / Terima kasih atas pesanan anda.</p>
                <p style="margin:0;">Commercial invoice — not a tax invoice or validated e-Invoice.</p>
                <p style="margin:4px 0 0;">Invois komersial, bukan invois cukai atau e-Invois yang disahkan.</p>
            </div>
        </td></tr>
        <tr><td class="email-action" align="center" style="padding:24px 0 0;">
            <a href="{{ route('invoices.show', $invoice) }}" style="display:inline-block; background-color:#243c35; border-radius:4px; padding:12px 24px; color:#ffffff; font-size:13px; font-weight:bold; text-decoration:none;">View / Print invoice</a>
            <p style="margin:12px 0 0; font-size:11px; color:#56665e;">Log in to view, print or save as PDF. / Log masuk untuk lihat, cetak atau simpan PDF.</p>
        </td></tr>
    </table>
</td></tr>
</table>
</body>
</html>
