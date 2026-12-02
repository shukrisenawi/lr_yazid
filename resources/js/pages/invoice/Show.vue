<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import InvoiceDocument from '@/components/InvoiceDocument.vue';
import { documentCopy as copy } from '@/lib/documentCopy';
import type { Invoice } from '@/types/invoice';
defineProps<{ invoice: Invoice; backUrl: string }>();
function print() {
    window.print();
}
</script>
<template>
    <Head :title="invoice.reference" />
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-8 print:p-0">
        <div
            class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden"
        >
            <Link
                :href="backUrl"
                class="text-sm text-neutral-600 underline underline-offset-4"
                >{{ copy.back }}</Link
            >
            <button
                class="inline-flex items-center gap-2 rounded-md bg-emerald-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-emerald-800 active:scale-[0.98]"
                @click="print"
            >
                <Printer class="size-4" aria-hidden="true" />{{ copy.print }}
            </button>
        </div>
        <InvoiceDocument :invoice="invoice" />
    </div>
</template>
