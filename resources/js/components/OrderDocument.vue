<script setup lang="ts">
import { computed } from 'vue';
import InvoiceDocument from '@/components/InvoiceDocument.vue';
import type { Order } from '@/types/commerce';
import type { Invoice } from '@/types/invoice';
const props = defineProps<{ order: Order }>();
// A presentation-only document; this does not issue or persist an invoice.
const document = computed<Invoice>(() => ({
    id: props.order.id,
    reference: props.order.reference,
    issued_at: props.order.created_at,
    snapshot: {
        seller: {
            seller_name: 'Order summary / Ringkasan pesanan',
            seller_address: '',
            seller_email: '',
            registration_number: null,
            footer_note: props.order.notes,
        },
        buyer: {
            customer_name: props.order.customer_name,
            customer_email: props.order.customer_email,
            customer_phone: props.order.customer_phone,
            shipping_address: props.order.shipping_address,
        },
        order_reference: props.order.reference,
        payment_reference: props.order.payment_status.replaceAll('_', ' '),
        paid_at: props.order.created_at,
        currency: props.order.currency ?? 'MYR',
        subtotal_sen: props.order.subtotal_sen,
        shipping_fee_sen: props.order.shipping_fee_sen,
        total_sen: props.order.total_sen,
        items: props.order.items,
    },
}));
</script>
<template>
    <InvoiceDocument :invoice="document" summary />
</template>
