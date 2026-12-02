<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ShoppingCart } from '@lucide/vue';
import CartBadge from '@/components/CartBadge.vue';

const page = usePage();
</script>

<template>
    <Link
        v-if="page.props.auth.user?.role !== 'admin'"
        href="/cart"
        class="fixed right-4 bottom-6 z-40 flex size-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg ring-1 ring-border transition-colors hover:bg-primary/90 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring sm:right-6"
        :aria-label="`View cart (${page.props.cartCount} items) and checkout`"
        title="View cart and checkout"
    >
        <ShoppingCart :size="24" aria-hidden="true" />
        <span
            class="absolute -top-1 -right-1 rounded-full ring-2 ring-background"
        >
            <CartBadge />
        </span>
    </Link>
</template>
