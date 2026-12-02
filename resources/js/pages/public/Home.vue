<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowUpRight, ShieldCheck, Users, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import ProductCard from '@/components/ProductCard.vue';
import HomeBanner from '@/components/HomeBanner.vue';
import type { PublicBanner } from '@/types/website';
import type { ProductCardData, Category } from '@/types/catalog';
const props = defineProps<{
    banners: PublicBanner[];
    featured: ProductCardData[];
    latest: ProductCardData[];
    categories: Category[];
}>();
const page = usePage();
const copy = computed(() => page.props.copy as Record<string, string>);
const heroProduct = computed(() =>
    [...props.featured, ...props.latest].find((product) => product.images[0]),
);
</script>

<template>
    <Head title="Home"
        ><meta head-key="description" name="description" :content="copy.intro"
    /></Head>
    <div class="home-refresh storefront-soft">
        <div v-if="banners.length" class="brand-backdrop">
            <HomeBanner :banners="banners" />
        </div>
        <section v-else class="brand-hero relative isolate overflow-hidden">
            <div
                class="relative mx-auto grid max-w-7xl items-center gap-10 px-6 py-12 md:grid-cols-[1.1fr_0.9fr] md:py-16"
            >
                <div class="hero-copy">
                    <p
                        class="mb-5 flex items-center gap-3 text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                    >
                        <span
                            class="h-0.5 w-8 bg-[var(--brand-orange)]"
                            aria-hidden="true"
                        ></span>
                        {{ page.props.website.website_name }}
                    </p>
                    <h1
                        class="max-w-xl text-4xl leading-[1.1] font-semibold tracking-tight sm:text-5xl lg:text-6xl"
                    >
                        {{ copy.headline }}
                    </h1>
                    <p
                        class="mt-5 max-w-md text-lg leading-relaxed text-muted-foreground"
                    >
                        {{ copy.intro }}
                    </p>
                    <Link
                        href="/products"
                        class="brand-button mt-7 inline-flex items-center gap-5 rounded-md bg-primary px-6 py-3.5 font-medium text-primary-foreground"
                    >
                        Browse products
                        <ArrowUpRight :size="18" />
                    </Link>
                </div>
                <div
                    class="hero-art relative mx-auto flex aspect-square w-full max-w-[440px] items-center justify-center"
                >
                    <Link
                        v-if="heroProduct"
                        :href="`/products/${heroProduct.slug}`"
                        class="hero-product"
                    >
                        <img
                            :src="heroProduct.images[0].url"
                            :alt="heroProduct.name"
                            width="600"
                            height="600"
                            fetchpriority="high"
                        />
                        <span class="hero-product-caption"
                            ><span>{{ heroProduct.name }}</span
                            ><ArrowUpRight :size="20"
                        /></span>
                    </Link>
                    <img
                        v-else
                        src="/images/brand/logo-mark.png"
                        alt="csiti.my shopping cart with colourful shopping bags"
                        width="1027"
                        height="965"
                        fetchpriority="high"
                        class="relative w-[82%] object-contain drop-shadow-xl"
                    />
                </div>
            </div>
        </section>
        <section
            v-if="featured.length"
            class="mx-auto max-w-7xl px-6 pt-12 pb-16"
        >
            <div class="mb-8 flex items-center justify-between gap-4">
                <h2 class="text-3xl font-semibold tracking-tight">
                    Selected for your everyday
                </h2>
                <Link href="/products" class="text-sm underline"
                    >View all products</Link
                >
            </div>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <ProductCard
                    v-for="product in featured"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>
        <section v-if="latest.length" class="mx-auto max-w-7xl px-6 pb-16">
            <h2 class="mb-8 text-3xl font-semibold">New to the collection</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <ProductCard
                    v-for="product in latest"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>
        <nav
            v-if="categories.length"
            aria-label="Product categories"
            class="mx-auto flex max-w-7xl flex-wrap items-center gap-4 px-6 pb-12"
        >
            <h2 class="mr-4 font-medium">Explore categories</h2>
            <Link
                v-for="category in categories"
                :key="category.id"
                :href="`/products?category=${category.id}`"
                class="rounded-md border px-4 py-2 text-sm hover:underline"
                >{{ category.name }}</Link
            >
        </nav>
        <section
            class="mx-auto grid max-w-7xl gap-8 border-t border-stone-200 px-6 py-10 md:grid-cols-3 dark:border-stone-800"
        >
            <div class="flex gap-4">
                <Sparkles class="mt-1 shrink-0 text-emerald-700" />
                <div>
                    <h2 class="font-semibold">Considered essentials</h2>
                    <p
                        class="mt-2 text-sm leading-relaxed text-stone-600 dark:text-stone-400"
                    >
                        A thoughtful approach to everyday living.
                    </p>
                </div>
            </div>
            <div class="flex gap-4">
                <Users class="mt-1 shrink-0 text-emerald-700" />
                <div>
                    <h2 class="font-semibold">A personal connection</h2>
                    <p
                        class="mt-2 text-sm leading-relaxed text-stone-600 dark:text-stone-400"
                    >
                        One account for your collective experience.
                    </p>
                </div>
            </div>
            <div class="flex gap-4">
                <ShieldCheck class="mt-1 shrink-0 text-emerald-700" />
                <div>
                    <h2 class="font-semibold">Your account, protected</h2>
                    <p
                        class="mt-2 text-sm leading-relaxed text-stone-600 dark:text-stone-400"
                    >
                        Email verification and additional security controls.
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>

<style scoped>
.home-refresh {
    padding-bottom: 24px;
}
.brand-hero {
    margin: 24px auto 0;
    max-width: 1280px;
    border: 1px solid var(--soft-border);
    border-radius: 24px;
    background:
        radial-gradient(
            ellipse at 85% 15%,
            rgb(67 141 224 / 12%),
            transparent 58%
        ),
        radial-gradient(
            ellipse at 10% 100%,
            rgb(255 152 0 / 7%),
            transparent 50%
        ),
        var(--soft-panel);
}
.brand-backdrop {
    display: flow-root;
    background: transparent;
}
.brand-hero::before {
    display: none;
}
.hero-art {
    max-width: 400px;
}
.hero-product {
    display: block;
    width: 100%;
    overflow: hidden;
    border-radius: 16px;
    background: var(--soft-panel);
    transform: rotate(3deg);
    box-shadow: 0 12px 36px rgb(7 61 121 / 5%);
    transition: transform 240ms ease;
}
.hero-product:hover {
    transform: rotate(0);
}
.hero-product img {
    width: 100%;
    aspect-ratio: 1.12;
    object-fit: cover;
}
.hero-product-caption {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 18px 22px;
    font-weight: 600;
}
.home-refresh :deep(article) {
    padding: 12px 12px 20px;
    border: 1px solid var(--soft-border);
    border-radius: 16px;
    background: var(--soft-panel);
}
.home-refresh nav a {
    background: var(--soft-panel);
    border-radius: 999px;
}
.home-refresh > section:last-child {
    border-radius: 20px;
    background: var(--soft-tint);
}
@media (max-width: 767px) {
    .brand-hero {
        margin: 12px;
        border-radius: 20px;
    }
    .hero-art {
        max-width: 300px;
    }
    .hero-product {
        transform: none;
    }
    .home-refresh > section:last-child {
        margin-inline: 12px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .hero-product {
        transition: none;
        transform: none;
    }
}
</style>
