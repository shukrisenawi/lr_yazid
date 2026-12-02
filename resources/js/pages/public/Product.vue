<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ProductCard from '@/components/ProductCard.vue';
import AddToCartForm from '@/components/AddToCartForm.vue';
import { money, type Product, type ProductCardData } from '@/types/catalog';
const props = defineProps<{ product: Product; related: ProductCardData[] }>();
const imageIndex = ref(0);
const variantId = ref<number | ''>('');
const variant = computed(() =>
    props.product.variants?.find((item) => item.id === variantId.value),
);
watch(variant, (value) => {
    const index = props.product.images.findIndex(
        (image) => image.id === value?.product_image_id,
    );
    if (index >= 0) imageIndex.value = index;
});
</script>
<template>
    <Head :title="product.seo_title || product.name"
        ><meta
            name="description"
            :content="product.meta_description || product.short_description"
    /></Head>
    <div class="product-refresh">
        <div class="mx-auto max-w-7xl px-6 py-10">
            <Link
                href="/products"
                class="text-sm text-muted-foreground hover:underline"
                >← All products</Link
            >
            <div class="product-stage mt-8 grid gap-10 md:grid-cols-2">
                <section aria-label="Product gallery" class="product-gallery">
                    <img
                        v-if="product.images[imageIndex]"
                        :src="product.images[imageIndex].url"
                        :alt="product.images[imageIndex].alt || product.name"
                        class="aspect-square w-full rounded-lg object-cover"
                        width="800"
                        height="800"
                    />
                    <div
                        v-else
                        class="flex aspect-square items-center justify-center rounded-lg bg-muted text-muted-foreground"
                    >
                        No image available
                    </div>
                    <div class="mt-4 flex gap-3 overflow-x-auto">
                        <button
                            v-for="(image, index) in product.images"
                            :key="image.id"
                            :aria-label="`View image ${index + 1}`"
                            :aria-pressed="imageIndex === index"
                            :class="{ 'selected-image': imageIndex === index }"
                            class="shrink-0 rounded-md border p-1"
                            @click="imageIndex = index"
                        >
                            <img
                                :src="image.url"
                                :alt="image.alt"
                                class="size-20 rounded object-cover"
                            />
                        </button>
                    </div>
                </section>
                <section class="product-summary">
                    <p class="text-sm text-muted-foreground">
                        {{ product.category?.name }}
                    </p>
                    <h1 class="mt-3 text-4xl font-semibold tracking-tight">
                        {{ product.name }}
                    </h1>
                    <p class="mt-6 text-2xl">
                        {{
                            money(
                                variant?.price_sen ?? product.current_price_sen,
                            )
                        }}
                        <del
                            v-if="
                                !variant &&
                                product.current_price_sen < product.price_sen
                            "
                            class="ml-2 text-lg text-muted-foreground"
                            >{{ money(product.price_sen) }}</del
                        >
                    </p>
                    <p class="mt-6 leading-relaxed text-muted-foreground">
                        {{ product.short_description }}
                    </p>
                    <label
                        v-if="product.variants?.length"
                        class="mt-6 grid max-w-sm gap-2 text-sm"
                        ><span
                            >Choose an option
                            <span class="text-red-600" aria-hidden="true"
                                >*</span
                            ></span
                        ><select
                            v-model="variantId"
                            class="rounded-md border bg-background p-3"
                        >
                            <option value="">Select an option</option>
                            <option
                                v-for="item in product.variants"
                                :key="item.id"
                                :value="item.id"
                            >
                                {{ item.name }} · {{ money(item.price_sen) }}
                            </option>
                        </select></label
                    >
                    <p class="mt-6 text-sm">
                        {{
                            product.type === 'membership'
                                ? 'Membership · No shipping'
                                : (variant?.stock ?? product.stock) > 0
                                  ? 'In stock'
                                  : 'Out of stock'
                        }}
                    </p>
                    <dl
                        v-if="variant?.attributes?.length"
                        class="mt-4 grid grid-cols-2 gap-2 text-sm"
                    >
                        <template
                            v-for="attribute in variant.attributes"
                            :key="attribute.name"
                            ><dt class="text-muted-foreground">
                                {{ attribute.name }}
                            </dt>
                            <dd>{{ attribute.value }}</dd></template
                        >
                    </dl>
                    <p class="mt-3 text-xs text-muted-foreground">
                        SKU: {{ variant?.sku ?? product.sku }}
                    </p>
                    <AddToCartForm
                        :product-id="product.id"
                        :variant-id="variant?.id ?? null"
                        :available="
                            product.type === 'membership'
                                ? 1
                                : (variant?.stock ?? product.stock)
                        "
                        :requires-variant="
                            (product.variants?.length ?? 0) > 0 ||
                            (product.variants_count ?? 0) > 0
                        "
                    />
                </section>
            </div>
            <section class="product-description mt-16 max-w-3xl">
                <h2 class="mb-6 text-2xl font-semibold">About this product</h2>
                <div class="rich-content" v-html="product.description" />
            </section>
            <section v-if="related.length" class="mt-16">
                <h2 class="mb-8 text-2xl font-semibold">You may also like</h2>
                <div class="grid gap-6 sm:grid-cols-3">
                    <ProductCard
                        v-for="item in related"
                        :key="item.id"
                        :product="item"
                    />
                </div>
            </section>
        </div>
    </div>
</template>

<style scoped>
.product-refresh {
    background: color-mix(in srgb, var(--background) 75%, #dbeaf6);
    min-height: 80dvh;
    padding-bottom: 24px;
}
.product-stage {
    padding: 24px;
    border: 1px solid var(--border);
    border-radius: 24px;
    background: var(--card);
    box-shadow: 0 12px 48px rgb(7 61 121 / 5%);
}
.product-gallery {
    padding: 16px;
    border-radius: 16px;
    background: color-mix(in srgb, var(--background) 60%, #c9def4);
}
.product-gallery > img {
    border-radius: 12px;
}
.product-gallery button {
    background: var(--card);
}
.product-gallery .selected-image {
    border-color: var(--primary);
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}
.product-summary {
    padding: 24px 16px;
}
.product-summary > p:first-child {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 999px;
    color: var(--primary);
    background: var(--secondary);
}
.product-summary h1 {
    font-size: clamp(2rem, 3.4vw, 3.5rem);
    line-height: 1.1;
}
.product-summary > p:nth-of-type(2) {
    font-weight: 600;
    color: var(--primary);
}
.product-summary :deep(form) {
    padding-top: 24px;
    border-top: 1px solid var(--border);
}
.product-summary :deep(form button) {
    min-height: 48px;
    padding-inline: 28px;
}
.product-summary :deep(input),
.product-summary select {
    background: var(--background);
}
.product-description {
    max-width: none;
    padding: 32px;
    border-radius: 20px;
    background: color-mix(in srgb, var(--background) 65%, #c9def4);
}
.product-description :deep(.rich-content) {
    max-width: 70ch;
}
.product-refresh :deep(article) {
    padding: 12px 12px 20px;
    border: 1px solid var(--border);
    border-radius: 16px;
    background: var(--card);
}
@media (max-width: 767px) {
    .product-refresh > div {
        padding: 24px 16px;
    }
    .product-stage {
        gap: 20px;
        padding: 12px;
        border-radius: 20px;
    }
    .product-gallery {
        padding: 10px;
    }
    .product-summary {
        padding: 12px;
    }
    .product-description {
        margin-top: 32px;
        padding: 24px;
    }
}
</style>
