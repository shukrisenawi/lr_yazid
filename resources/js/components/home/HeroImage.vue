<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
defineProps<{
    src: string;
    alt: string;
    href?: string;
    caption?: string;
    priority?: boolean;
}>();
</script>
<template>
    <component :is="href ? Link : 'div'" :href="href" class="design-image">
        <img
            :src="src"
            :alt="alt"
            width="800"
            height="900"
            :fetchpriority="priority ? 'high' : 'auto'"
            :loading="priority ? 'eager' : 'lazy'"
        />
        <span v-if="caption" class="design-image-caption"
            >{{ caption }}<ArrowUpRight :size="18" aria-hidden="true"
        /></span>
    </component>
</template>
