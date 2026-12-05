<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
defineProps<{
    src: string;
    videoUrl?: string;
    alt: string;
    href?: string;
    caption?: string;
    priority?: boolean;
    contain?: boolean;
}>();
</script>
<template>
    <component
        :is="href && !videoUrl ? Link : 'div'"
        :href="videoUrl ? undefined : href"
        class="design-image"
        :class="{ 'image-contain': contain }"
    >
        <iframe
            v-if="videoUrl"
            :src="videoUrl"
            :title="alt"
            allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
            allowfullscreen
            class="aspect-video min-h-64 w-full border-0"
        />
        <img
            v-else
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
