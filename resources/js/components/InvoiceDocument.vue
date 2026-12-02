<script setup lang="ts">
import { documentCopy as copy } from '@/lib/documentCopy';
import { money } from '@/types/catalog';
import { dateTime } from '@/types/commerce';
import type { Invoice } from '@/types/invoice';
defineProps<{ invoice: Invoice; summary?: boolean }>();
</script>

<template>
    <article class="invoice-document" aria-label="Invoice document">
        <header class="document-header">
            <div>
                <p class="document-label">
                    {{
                        summary
                            ? 'Order document / Dokumen pesanan'
                            : 'Issued by / Dikeluarkan oleh'
                    }}
                </p>
                <h2 class="seller-name">
                    {{ invoice.snapshot.seller.seller_name }}
                </h2>
                <p class="address">
                    {{ invoice.snapshot.seller.seller_address }}
                </p>
                <p>{{ invoice.snapshot.seller.seller_email }}</p>
                <p v-if="invoice.snapshot.seller.registration_number">
                    Reg. {{ invoice.snapshot.seller.registration_number }}
                </p>
            </div>
            <div class="document-number">
                <h1>{{ summary ? 'ORDER' : 'INVOICE' }}</h1>
                <p class="invoice-reference">{{ invoice.reference }}</p>
                <p>
                    {{ summary ? 'Order date' : copy.issued }}:
                    {{ dateTime(invoice.issued_at) }}
                </p>
            </div>
        </header>

        <div class="document-parties">
            <section>
                <h2 class="document-label">{{ copy.buyer }} / Pelanggan</h2>
                <p class="buyer-name">
                    {{ invoice.snapshot.buyer.customer_name }}
                </p>
                <p>{{ invoice.snapshot.buyer.customer_email }}</p>
                <p>{{ invoice.snapshot.buyer.customer_phone }}</p>
                <template v-if="invoice.snapshot.buyer.shipping_address">
                    <p class="address">
                        {{ invoice.snapshot.buyer.shipping_address.line1 }}
                        <template
                            v-if="invoice.snapshot.buyer.shipping_address.line2"
                            ><br />{{
                                invoice.snapshot.buyer.shipping_address.line2
                            }}</template
                        >
                        <br />{{
                            [
                                invoice.snapshot.buyer.shipping_address
                                    .postcode,
                                invoice.snapshot.buyer.shipping_address.city,
                                invoice.snapshot.buyer.shipping_address.state,
                            ]
                                .filter(Boolean)
                                .join(', ')
                        }}
                        <br />{{
                            invoice.snapshot.buyer.shipping_address.country_code
                        }}
                    </p>
                </template>
            </section>
            <dl class="document-details">
                <div>
                    <dt>{{ copy.order }}</dt>
                    <dd>{{ invoice.snapshot.order_reference }}</dd>
                </div>
                <div>
                    <dt>{{ summary ? 'Payment status' : copy.payment }}</dt>
                    <dd>{{ invoice.snapshot.payment_reference }}</dd>
                </div>
                <div>
                    <dt>{{ summary ? 'Order date' : copy.paid }}</dt>
                    <dd>{{ dateTime(invoice.snapshot.paid_at) }}</dd>
                </div>
                <div>
                    <dt>Currency</dt>
                    <dd>{{ invoice.snapshot.currency }}</dd>
                </div>
            </dl>
        </div>

        <div class="document-table-scroll">
            <table class="document-table">
                <caption class="sr-only">
                    Invoice items and prices in
                    {{
                        invoice.snapshot.currency
                    }}
                </caption>
                <thead>
                    <tr>
                        <th scope="col" class="item-number">No.</th>
                        <th scope="col">{{ copy.items }} / Butiran</th>
                        <th scope="col" class="numeric">Qty</th>
                        <th scope="col" class="numeric">{{ copy.unit }}</th>
                        <th scope="col" class="numeric">{{ copy.total }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(item, index) in invoice.snapshot.items"
                        :key="index"
                    >
                        <td class="item-number">
                            {{ String(index + 1).padStart(2, '0') }}
                        </td>
                        <td>
                            <strong>{{ item.product_name }}</strong>
                            <p class="item-sku">
                                {{
                                    [item.variant_name, item.sku]
                                        .filter(Boolean)
                                        .join(' · ')
                                }}
                            </p>
                        </td>
                        <td class="numeric">{{ item.quantity }}</td>
                        <td class="numeric">
                            {{ money(item.unit_price_sen) }}
                        </td>
                        <td class="numeric">
                            {{ money(item.line_total_sen) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="document-bottom">
            <div class="document-note">
                <h2 class="document-label">Notes / Catatan</h2>
                <p v-if="invoice.snapshot.seller.footer_note" class="address">
                    {{ invoice.snapshot.seller.footer_note }}
                </p>
                <p>
                    {{
                        summary
                            ? 'Please retain this order summary for your records.'
                            : 'Please retain this invoice for your records.'
                    }}
                </p>
            </div>
            <dl class="document-totals">
                <div>
                    <dt>{{ copy.subtotal }}</dt>
                    <dd>{{ money(invoice.snapshot.subtotal_sen) }}</dd>
                </div>
                <div>
                    <dt>{{ copy.shipping }}</dt>
                    <dd>{{ money(invoice.snapshot.shipping_fee_sen) }}</dd>
                </div>
                <div class="grand-total">
                    <dt>
                        {{ summary ? 'Order total' : 'Total paid' }}
                        <span>{{ invoice.snapshot.currency }}</span>
                    </dt>
                    <dd>{{ money(invoice.snapshot.total_sen) }}</dd>
                </div>
            </dl>
        </div>
        <footer class="document-footer">
            <p>Thank you for your order. / Terima kasih atas pesanan anda.</p>
            <p>
                {{
                    summary
                        ? 'Order summary only. Not an invoice or proof of payment. / Bukan invois atau bukti pembayaran.'
                        : copy.disclaimer
                }}
            </p>
        </footer>
    </article>
</template>

<style>
.invoice-document {
    --invoice-ink: #243c35;
    color: #27332e;
    background: white;
    border: 1px solid #ccd5d0;
    border-top: 5px solid var(--invoice-ink);
    box-shadow: 0 8px 32px #243c350a;
    padding: 36px;
    font-size: 12px;
    line-height: 1.7;
    overflow-wrap: anywhere;
    text-align: left;
    color-scheme: light;
}
.invoice-document p {
    margin: 0;
}
.document-header {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    padding-bottom: 28px;
    border-bottom: 2px solid var(--invoice-ink);
}
.invoice-document .document-label {
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #56665e;
    margin-bottom: 10px;
}
.seller-name {
    font-size: 21px;
    font-weight: 700;
    color: var(--invoice-ink);
    margin-bottom: 8px;
}
.invoice-document .address {
    white-space: pre-line;
    margin-top: 8px;
}
.document-number {
    text-align: right;
}
.document-number h1 {
    font-size: 32px;
    font-weight: 700;
    letter-spacing: 0.1em;
    line-height: 1.2;
    color: var(--invoice-ink);
}
.invoice-document .invoice-reference {
    margin: 12px 0 5px;
    font-weight: 600;
    font-size: 13px;
}
.document-parties {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border: 1px solid #ccd5d0;
    margin: 24px 0;
}
.document-parties > section {
    padding: 18px;
    border-right: 1px solid #ccd5d0;
}
.buyer-name {
    font-weight: 600;
    font-size: 14px;
}
.document-details {
    padding: 18px;
}
.document-details > div {
    margin-bottom: 10px;
}
.document-details > div:last-child {
    margin-bottom: 0;
}
.document-details dt {
    color: #56665e;
    font-size: 10px;
}
.document-details dd {
    font-weight: 500;
}
.document-table-scroll {
    overflow-x: auto;
}
.document-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.document-table th {
    background: #edf2ef;
    color: var(--invoice-ink);
    font-weight: 600;
}
.document-table th,
.document-table td {
    border: 1px solid #ccd5d0;
    padding: 12px 10px;
    vertical-align: top;
}
.document-table .numeric {
    text-align: right;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.document-table .item-number {
    width: 44px;
    white-space: nowrap;
    text-align: center;
    color: #56665e;
}
.invoice-document .item-sku {
    font-size: 10px;
    color: #56665e;
    margin-top: 4px;
}
.document-bottom {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-top: 24px;
}
.document-note {
    font-size: 11px;
    color: #56665e;
}
.document-totals {
    border: 1px solid #ccd5d0;
}
.document-totals > div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
}
.document-totals dd {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.document-totals .grand-total {
    background: #edf2ef;
    border-top: 2px solid var(--invoice-ink);
    font-size: 15px;
    font-weight: 700;
    color: var(--invoice-ink);
}
.grand-total span {
    display: block;
    font-size: 10px;
    font-weight: 500;
}
.document-footer {
    border-top: 1px solid #ccd5d0;
    padding-top: 18px;
    margin-top: 36px;
    font-size: 10px;
    color: #56665e;
}
.document-footer p:first-child {
    color: var(--invoice-ink);
    font-weight: 600;
    margin-bottom: 5px;
}
@media screen and (max-width: 640px) {
    .invoice-document {
        padding: 20px 14px;
    }
    .document-header,
    .document-parties,
    .document-bottom {
        grid-template-columns: 1fr;
        gap: 16px;
    }
    .document-number {
        text-align: left;
    }
    .document-parties {
        gap: 0;
    }
    .document-parties > section {
        border-right: 0;
        border-bottom: 1px solid #ccd5d0;
    }
    .document-table {
        min-width: 480px;
    }
}
@media print {
    @page {
        size: A4;
        margin: 12mm;
    }
    body:has(.invoice-document) {
        background: white !important;
    }
    body:has(.invoice-document)
        *:not(.invoice-document):not(.invoice-document *):not(
            :has(.invoice-document)
        ) {
        display: none !important;
    }
    body:has(.invoice-document) *:has(.invoice-document) {
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        min-height: 0 !important;
        height: auto !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: visible !important;
        background: white !important;
        border: 0 !important;
    }
    .invoice-document {
        width: 100%;
        margin: 0 !important;
        padding: 0;
        border: 0;
        border-top: 4px solid #243c35;
        padding-top: 16px;
        box-shadow: none;
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
    .document-table-scroll {
        overflow: visible;
    }
    .document-table {
        min-width: 0;
    }
    .document-table thead {
        display: table-header-group;
    }
    .document-table tr,
    .document-header,
    .document-parties,
    .document-bottom,
    .document-footer {
        break-inside: avoid;
    }
}
</style>
