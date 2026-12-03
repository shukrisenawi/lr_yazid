<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import RinggitInput from '@/components/RinggitInput.vue';
const props = defineProps<{
    settings: {
        shipping_fee_sen: number;
        shipping_enabled: boolean;
        reservation_minutes: number;
        reservation_mode: 'minutes' | 'days' | 'date';
        reservation_days: number | null;
        reservation_until: string | null;
    };
    today: string;
    timezone: string;
}>();
const form = useForm({
    shipping_fee_sen: props.settings.shipping_fee_sen,
    shipping_enabled: props.settings.shipping_enabled,
    reservation_minutes: props.settings.reservation_minutes,
    reservation_mode: props.settings.reservation_mode ?? 'minutes',
    reservation_days: props.settings.reservation_days ?? 1,
    reservation_until: props.settings.reservation_until ?? '',
});
</script>
<template>
    <Head title="Shipping Settings" />
    <div class="max-w-3xl p-6 md:p-10">
        <h1 class="text-3xl font-semibold">Shipping settings</h1>
        <p class="mt-3 text-muted-foreground">
            Configure flat-rate shipping within Malaysia. Existing orders retain
            their saved charges.
        </p>
        <form
            class="mt-8 space-y-6 rounded-xl border p-6"
            @submit.prevent="form.put('/admin/shipping')"
        >
            <div
                v-if="Object.keys(form.errors).length"
                role="alert"
                class="text-sm text-red-700"
            >
                {{ Object.values(form.errors).join(' ') }}
            </div>
            <label class="grid gap-2 text-sm"
                ><span
                    >Shipping charge (RM)
                    <span class="text-red-600" aria-hidden="true">*</span></span
                ><RinggitInput
                    v-model="form.shipping_fee_sen"
                    type="number"
                    min="0"
                    max="10000"
                    required
                    class="rounded-md border bg-transparent p-2.5"
                /><span class="text-xs text-muted-foreground"
                    >Enter the amount in RM, for example 10.00.</span
                ></label
            >
            <label class="grid gap-2 text-sm">
                <span
                    >Stock reservation type
                    <span class="text-red-600" aria-hidden="true">*</span></span
                >
                <select
                    v-model="form.reservation_mode"
                    required
                    class="rounded-md border bg-background p-2.5"
                >
                    <option value="minutes">Duration in minutes</option>
                    <option value="days">Duration in days</option>
                    <option value="date">Specific expiry date</option>
                </select>
                <span class="text-xs text-muted-foreground"
                    >Applies to new orders only. Existing orders keep their
                    original expiry.</span
                >
            </label>
            <label
                v-if="form.reservation_mode === 'minutes'"
                class="grid gap-2 text-sm"
                ><span
                    >Stock reservation duration (minutes)
                    <span class="text-red-600" aria-hidden="true">*</span></span
                ><input
                    v-model="form.reservation_minutes"
                    type="number"
                    min="5"
                    max="120"
                    required
                    class="rounded-md border bg-transparent p-2.5"
            /></label>
            <label
                v-else-if="form.reservation_mode === 'days'"
                class="grid gap-2 text-sm"
            >
                <span
                    >Stock reservation duration (days)
                    <span class="text-red-600" aria-hidden="true">*</span></span
                >
                <input
                    v-model="form.reservation_days"
                    type="number"
                    min="1"
                    max="365"
                    step="1"
                    required
                    class="rounded-md border bg-transparent p-2.5"
                />
                <span class="text-xs text-muted-foreground"
                    >1–365 days from the time each order is placed.</span
                >
            </label>
            <label v-else class="grid gap-2 text-sm">
                <span
                    >Stock reservation expiry date
                    <span class="text-red-600" aria-hidden="true">*</span></span
                >
                <input
                    v-model="form.reservation_until"
                    type="date"
                    :min="today"
                    required
                    class="rounded-md border bg-transparent p-2.5"
                />
                <span class="text-xs text-muted-foreground"
                    >Reserved until 23:59:59 on this date ({{ timezone }}). New
                    orders are blocked after this deadline until you update this
                    setting.</span
                >
            </label>
            <label class="flex items-center gap-2 text-sm"
                ><input
                    v-model="form.shipping_enabled"
                    type="checkbox"
                />Shipping available</label
            ><button
                :disabled="form.processing"
                class="rounded-md bg-emerald-800 px-5 py-2.5 text-white disabled:opacity-50"
            >
                {{ form.processing ? 'Saving…' : 'Save settings' }}
            </button>
        </form>
    </div>
</template>
