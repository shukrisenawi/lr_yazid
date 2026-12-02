<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    ShieldCheck,
    Users,
    Sparkles,
    ArrowRight,
} from '@lucide/vue';
import { computed } from 'vue';
import ProductCard from '@/components/ProductCard.vue';
import HomeBanner from '@/components/HomeBanner.vue';
import HomeHero from '@/components/home/HomeHero.vue';
import { homeDesigns } from '@/lib/homeDesigns';
import type { PublicBanner } from '@/types/website';
import type { ProductCardData, Category } from '@/types/catalog';

const props = defineProps<{
    banners: PublicBanner[];
    featured: ProductCardData[];
    latest: ProductCardData[];
    categories: Category[];
    previewTemplate?: string | null;
}>();
const page = usePage();
const template = computed(
    () =>
        props.previewTemplate ?? page.props.website.home_template ?? 'classic',
);
const design = computed(
    () => homeDesigns[template.value] ?? homeDesigns.classic,
);
const products = computed(() => [
    ...new Map(
        [...props.featured, ...props.latest].map((product) => [
            product.id,
            product,
        ]),
    ).values(),
]);
const heroProps = computed(() => ({
    template: template.value,
    products: products.value,
    categories: props.categories,
    siteName: page.props.website.website_name,
}));
const categoryFirst = computed(() =>
    ['catalog', 'discovery', 'compact'].includes(template.value),
);
const sections = computed(() => {
    const featured = {
        key: 'featured',
        title: design.value.featured,
        products: props.featured,
    };
    const latest = {
        key: 'latest',
        title: design.value.latest,
        products: props.latest,
    };
    return (
        template.value === 'discovery' ? [latest, featured] : [featured, latest]
    ).filter((section) => section.products.length);
});
</script>

<template>
    <Head title="Home"
        ><meta
            head-key="description"
            name="description"
            :content="design.intro"
    /></Head>
    <div class="home-design" :data-template="template">
        <aside v-if="previewTemplate" class="template-preview-note">
            <span
                >Template preview <strong>{{ design.label }}</strong> · Your
                live website is unchanged.</span
            >
            <Link href="/admin/website-settings"
                >Back to settings <ArrowUpRight :size="15"
            /></Link>
        </aside>

        <HomeBanner v-if="banners.length" :banners="banners" custom-layout>
            <template #default="{ banner }"
                ><HomeHero v-bind="heroProps" :banner="banner"
            /></template>
        </HomeBanner>
        <HomeHero v-else v-bind="heroProps" />

        <nav
            v-if="categories.length && categoryFirst"
            class="design-category-directory"
            aria-label="Product categories"
        >
            <div>
                <span class="category-intro">Find your own way</span>
                <h2>Explore by category</h2>
            </div>
            <Link
                v-for="(category, index) in categories"
                :key="category.id"
                :href="`/products?category=${category.id}`"
            >
                <span class="category-index">{{
                    String(index + 1).padStart(2, '0')
                }}</span
                >{{ category.name }}<ArrowUpRight :size="24" />
            </Link>
            <Link href="/products"
                ><span class="category-index">All</span>Everything in
                store<ArrowUpRight :size="24"
            /></Link>
        </nav>

        <section
            v-for="section in sections"
            :key="section.key"
            class="design-collection"
            :class="`collection-${section.key}`"
        >
            <header class="collection-heading">
                <h2>{{ section.title }}</h2>
                <Link href="/products"
                    >View all products <ArrowUpRight :size="18"
                /></Link>
            </header>
            <div class="design-products">
                <ProductCard
                    v-for="product in section.products"
                    :key="product.id"
                    :product="product"
                />
            </div>
        </section>
        <section v-if="!products.length" class="design-empty">
            <Sparkles :size="32" />
            <h2>A fresh collection is on its way.</h2>
            <p>Come back soon to discover your next everyday favourite.</p>
            <Link href="/products" class="design-cta"
                >Explore the store<ArrowRight :size="18"
            /></Link>
        </section>

        <nav
            v-if="categories.length && !categoryFirst"
            class="design-category-links"
            aria-label="Product categories"
        >
            <h2>Explore categories</h2>
            <Link
                v-for="category in categories"
                :key="category.id"
                :href="`/products?category=${category.id}`"
                >{{ category.name }}<ArrowUpRight :size="17"
            /></Link>
        </nav>

        <section class="design-membership">
            <span class="membership-mark" aria-hidden="true">+</span>
            <div>
                <h2>There’s more to being part of it.</h2>
                <p>
                    Explore VIP membership and discover a more personal
                    connection.
                </p>
            </div>
            <Link href="/vip-membership"
                >Explore membership <ArrowUpRight :size="18"
            /></Link>
        </section>
        <section class="design-benefits" aria-label="Shopping with us">
            <div>
                <Sparkles :size="22" /><span
                    ><strong>Considered essentials</strong
                    ><small
                        >A thoughtful approach to everyday living.</small
                    ></span
                >
            </div>
            <div>
                <Users :size="22" /><span
                    ><strong>A personal connection</strong
                    ><small
                        >One account for your collective experience.</small
                    ></span
                >
            </div>
            <div>
                <ShieldCheck :size="22" /><span
                    ><strong>Your account, protected</strong
                    ><small
                        >Email verification and additional security
                        controls.</small
                    ></span
                >
            </div>
        </section>
    </div>
</template>
