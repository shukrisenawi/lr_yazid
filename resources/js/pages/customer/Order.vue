<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import InvoiceDocument from '@/components/InvoiceDocument.vue';
import OrderDocument from '@/components/OrderDocument.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { manualRefundCopy as refundCopy } from '@/lib/manualRefundCopy';
import { money } from '@/types/catalog';
import { dateTime, type Order } from '@/types/commerce';
defineProps<{ order: Order; paymentEnabled: boolean }>();
const form = useForm({});
function print() {
    window.print();
}
function cancel(id: number) {
    if (
        confirm('Cancel this pending order and release any stock reservations?')
    )
        form.post(`/orders/${id}/cancel`, { preserveScroll: true });
}
</script>
<template>
    <Head :title="order.reference" />
    <div class="mx-auto w-full max-w-5xl p-6 md:p-10">
        <Link href="/orders" class="text-sm text-muted-foreground"
            >← My orders</Link
        >
        <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-2xl font-semibold tracking-tight md:text-3xl">
                {{ order.reference }}
            </h1>
            <StatusBadge :status="order.payment_status" />
        </div>
        <p class="mt-3 text-sm text-muted-foreground">
            {{ dateTime(order.created_at) }} · MYR
        </p>
        <Link
            v-if="order.invoice"
            :href="`/invoices/${order.invoice.id}`"
            class="mt-4 inline-block text-sm underline"
            >{{ order.invoice.reference }}</Link
        >
        <section
            v-if="['pending', 'failed'].includes(order.payment_status)"
            class="mt-6 rounded-lg border bg-muted/50 p-5 text-sm leading-relaxed"
        >
            <h2 class="font-semibold">Awaiting payment</h2>
            <p class="mt-2 text-muted-foreground">
                {{
                    order.shipping_address
                        ? 'Stock is reserved until'
                        : 'Complete payment before'
                }}
                {{ dateTime(order.expires_at) }} (Malaysia time).
                {{
                    paymentEnabled
                        ? 'Continue to ToyyibPay to complete your payment.'
                        : 'Payment collection is unavailable or the order has expired.'
                }}
            </p>
            <button
                v-if="paymentEnabled"
                :disabled="form.processing"
                class="mt-4 mr-5 rounded-md bg-emerald-800 px-5 py-2.5 text-white disabled:opacity-50"
                @click="form.post(`/orders/${order.id}/pay`)"
            >
                {{
                    form.processing
                        ? 'Preparing payment…'
                        : order.payment_status === 'failed'
                          ? 'Retry payment'
                          : 'Pay with ToyyibPay'
                }}
            </button>
            <button
                :disabled="form.processing"
                class="mt-4 underline disabled:opacity-50"
                @click="cancel(order.id)"
            >
                Cancel pending order
            </button>
        </section>
        <p
            v-if="order.payments?.some((payment) => payment.requires_review)"
            role="alert"
            class="mt-5 rounded-md border p-4 text-sm"
        >
            A payment requires administrator review. Do not make another
            payment. Please contact support with your order reference.
        </p>
        <section
            v-if="order.payments?.length"
            class="mt-8 rounded-lg border p-5"
        >
            <h2 class="font-semibold">Payment attempts</h2>
            <div
                v-for="payment in order.payments"
                :key="payment.id"
                class="mt-4 flex flex-wrap justify-between gap-3 text-sm"
            >
                <div>
                    <p>{{ payment.reference }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Bill: {{ payment.bill_code || 'Not confirmed' }}
                    </p>
                </div>
                <StatusBadge :status="payment.status" />
            </div>
        </section>
        <p
            v-if="order.cancellation_reason"
            class="mt-5 text-sm text-muted-foreground"
        >
            Cancellation reason:
            {{ order.cancellation_reason.replaceAll('_', ' ') }}
        </p>
        <p
            v-if="Object.keys(form.errors).length"
            role="alert"
            class="mt-4 text-sm text-red-700"
        >
            {{ Object.values(form.errors).join(' ') }}
        </p>
        <div>
            <div class="mt-6 flex justify-end print:hidden">
                <button
                    class="rounded-md bg-emerald-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-800"
                    @click="print"
                >
                    Print / Save PDF
                </button>
            </div>
            <InvoiceDocument
                v-if="order.invoice"
                :invoice="order.invoice"
                class="mt-4"
            />
            <OrderDocument v-else :order="order" class="mt-4" />
            <div class="mt-4 space-y-3 text-sm print:hidden">
                <p v-if="order.fulfillment_status">
                    Fulfillment status: {{ order.fulfillment_status }}
                </p>
                <p v-if="order.notes">
                    <strong>Order notes:</strong> {{ order.notes }}
                </p>
            </div>
            <p v-if="order.tracking_number" class="mt-4 text-sm print:hidden">
                {{ order.courier_name }} · {{ order.tracking_number }}
            </p>
        </div>
        <section
            v-if="order.manual_refunds?.length"
            class="mt-8 rounded-xl border p-6"
        >
            <h2 class="text-xl font-semibold">{{ refundCopy.title }}</h2>
            <p class="mt-3 text-sm leading-relaxed text-muted-foreground">
                {{ refundCopy.customerHelp }}
            </p>
            <ul class="mt-4 space-y-3">
                <li
                    v-for="refund in order.manual_refunds"
                    :key="refund.id"
                    class="text-sm [overflow-wrap:anywhere]"
                >
                    {{ refund.reference }} · {{ money(refund.amount_sen) }} ·
                    {{ dateTime(refund.refunded_at) }}
                    <p v-if="refund.environment === 'sandbox'" class="mt-2">
                        {{ refundCopy.sandbox }}
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
