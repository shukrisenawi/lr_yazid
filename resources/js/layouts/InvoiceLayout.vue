<script setup lang="ts">
import WebsiteHead from '@/components/WebsiteHead.vue';
</script>
<template>
    <WebsiteHead />
    <main class="min-h-screen bg-neutral-100 text-neutral-950 print:bg-white">
        <slot />
    </main>
</template>
