<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
defineProps<{
    headline: string;
    intro?: string | null;
    label: string;
    href: string;
}>();
</script>
<template>
    <div class="design-hero-copy">
        <h1>{{ headline }}</h1>
        <p v-if="intro">{{ intro }}</p>
        <Link v-if="label && href" :href="href" class="design-cta"
            >{{ label }}<ArrowUpRight :size="18" aria-hidden="true"
        /></Link>
    </div>
</template>
