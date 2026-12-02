<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

defineProps<{ compact?: boolean }>();
const page = usePage();
</script>

<template>
    <img
        :src="page.props.website?.logo_url || '/images/brand/go-csiti.webp'"
        :alt="page.props.website?.website_name || page.props.name"
        width="180"
        height="180"
        class="object-contain"
    />
</template>
