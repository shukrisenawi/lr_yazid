<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Search, ShieldCheck } from '@lucide/vue';
import HeroCopy from './HeroCopy.vue';
import HeroImage from './HeroImage.vue';
import { homeDesigns } from '@/lib/homeDesigns';
import { money, type Category, type ProductCardData } from '@/types/catalog';
import type { PublicBanner } from '@/types/website';
const props = defineProps<{
    template: string;
    products: ProductCardData[];
    categories: Category[];
    siteName: string;
    banner?: PublicBanner;
}>();
const design = computed(
    () => homeDesigns[props.template] ?? homeDesigns.executive,
);
const photos = computed(() =>
    props.products.filter((product) => product.images[0]),
);
const picture = (index: number) => {
    if (index === 0 && props.banner)
        return {
            src: props.banner.image_url ?? '',
            videoUrl: props.banner.youtube_embed_url ?? undefined,
            alt: props.banner.image_alt || props.banner.title,
            href: props.banner.link_path || undefined,
            caption: props.banner.title,
        };
    const product = photos.value[index % (photos.value.length || 1)];
    return product
        ? {
              src: product.images[0].url,
              alt: product.images[0].alt || product.name,
              href: `/products/${product.slug}`,
              caption: product.name,
          }
        : {
              src: '/images/brand/go-csiti.webp',
              alt: props.siteName,
              caption: '',
              contain: true,
          };
};
const content = computed(() => ({
    headline: props.banner?.title ?? design.value.headline,
    intro: props.banner ? props.banner.subtitle : design.value.intro,
    label: props.banner
        ? (props.banner.link_label ?? '')
        : (design.value.primaryLabel ?? 'View collection'),
    href: props.banner
        ? (props.banner.link_path ?? '')
        : (design.value.primaryHref ?? '/products'),
}));
const photoCount = computed(() =>
    Math.max(1, Math.min(3, photos.value.length)),
);
</script>
<template>
    <section
        class="design-hero"
        :class="`hero-${template}`"
        :data-composition="template"
        :aria-label="design.label"
    >
        <template v-if="template === 'original'">
            <div class="original-hero-inner">
                <div class="original-hero-copy">
                    <p class="original-brand-label">
                        <span aria-hidden="true"></span>{{ siteName }}
                    </p>
                    <HeroCopy v-bind="content" />
                </div>
                <div class="original-hero-art">
                    <HeroImage
                        v-bind="picture(0)"
                        priority
                        class="original-hero-product"
                    />
                </div>
            </div>
        </template>
        <template v-else-if="template === 'executive'">
            <div class="executive-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div class="executive-visual">
                <HeroImage v-bind="picture(0)" priority />
                <div class="executive-detail">
                    <span>Our collection</span
                    ><Link href="/products"
                        >Explore products <ArrowRight :size="16"
                    /></Link>
                </div>
            </div>
        </template>
        <template v-else-if="template === 'corporate'">
            <div class="corporate-heading">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div
                class="corporate-panorama"
                :style="{ '--photo-count': photoCount }"
            >
                <HeroImage
                    v-for="(_, index) in photoCount"
                    :key="index"
                    v-bind="picture(index)"
                    :priority="index === 0"
                />
            </div>
        </template>
        <template v-else-if="template === 'enterprise'">
            <nav class="enterprise-directory" aria-label="Browse categories">
                <h2>Product directory</h2>
                <Link
                    v-for="category in categories.slice(0, 5)"
                    :key="category.id"
                    :href="`/products?category=${category.id}`"
                    >{{ category.name }}<ArrowRight :size="16" /></Link
                ><Link href="/products"
                    >All products <ArrowRight :size="16"
                /></Link>
            </nav>
            <div class="enterprise-feature">
                <HeroCopy v-bind="content" /><HeroImage
                    v-bind="picture(0)"
                    priority
                />
            </div>
        </template>
        <template v-else-if="template === 'monochrome'">
            <HeroImage
                v-bind="picture(0)"
                priority
                class="monochrome-portrait"
            />
            <div class="monochrome-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
                <div class="professional-footnote">
                    Product information, pricing and availability are available
                    in our catalogue.
                </div>
            </div>
        </template>
        <template v-else-if="template === 'brand'">
            <div class="brand-standard-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div class="brand-standard-images">
                <HeroImage v-bind="picture(0)" priority /><HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                />
            </div>
        </template>
        <template v-else-if="template === 'institution'">
            <div class="institution-heading">
                <div class="institution-title">
                    <span class="design-eyebrow">{{ siteName }}</span
                    ><HeroCopy v-bind="content" />
                </div>
                <HeroImage v-bind="picture(0)" priority />
            </div>
            <nav class="institution-links" aria-label="Store information">
                <Link href="/products"
                    >Product collection <ArrowRight :size="16" /></Link
                ><Link href="/vip-membership"
                    >VIP membership <ArrowRight :size="16" /></Link
                ><Link href="/login"
                    >Your account <ArrowRight :size="16"
                /></Link>
            </nav>
        </template>
        <template v-else-if="template === 'publication'">
            <div class="publication-cover">
                <div class="publication-label">
                    {{ siteName }} / Collection notes
                </div>
                <HeroImage v-bind="picture(0)" priority />
            </div>
            <div class="publication-copy">
                <span class="design-eyebrow">The collection</span
                ><HeroCopy v-bind="content" />
                <div v-if="photos.length > 1" class="publication-reference">
                    <img
                        :src="picture(1).src"
                        :alt="picture(1).alt"
                        width="80"
                        height="80"
                    /><span
                        >A closer look at the products in our collection.</span
                    >
                </div>
            </div>
        </template>
        <template v-else-if="template === 'showroom'">
            <div class="showroom-stage">
                <HeroImage v-bind="picture(0)" priority />
            </div>
            <div class="showroom-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
                <dl v-if="products[0]" class="showroom-details">
                    <div>
                        <dt>Featured product</dt>
                        <dd>{{ products[0].name }}</dd>
                    </div>
                    <div>
                        <dt>Price</dt>
                        <dd>{{ money(products[0].current_price_sen) }}</dd>
                    </div>
                </dl>
            </div>
        </template>
        <template v-else-if="template === 'curated'">
            <div class="curated-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div
                class="curated-index"
                :style="{
                    '--photo-count': Math.max(1, Math.min(2, photos.length)),
                }"
            >
                <HeroImage v-bind="picture(0)" priority /><HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                />
            </div>
        </template>
        <template v-else-if="template === 'commerce'">
            <div class="commerce-copy">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
                <form
                    action="/products"
                    method="get"
                    class="professional-search"
                >
                    <label for="catalogue-search">Search the catalogue</label>
                    <div>
                        <Search :size="18" aria-hidden="true" /><input
                            id="catalogue-search"
                            type="search"
                            name="search"
                            placeholder="Product name or keyword"
                            maxlength="100"
                        /><button type="submit">
                            Search <ArrowRight :size="16" />
                        </button>
                    </div>
                </form>
            </div>
            <div class="commerce-panel">
                <HeroImage v-bind="picture(0)" priority /><Link href="/products"
                    >Browse the complete collection <ArrowRight :size="17"
                /></Link>
            </div>
        </template>
        <template v-else-if="template === 'membership'">
            <div class="membership-introduction">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div class="membership-panel">
                <HeroImage v-bind="picture(0)" priority />
                <div class="membership-panel-footer">
                    <ShieldCheck :size="22" /><span
                        >One account for products and membership.</span
                    >
                </div>
            </div>
        </template>
        <template v-else-if="template === 'heritage'">
            <div class="heritage-heading">
                <span class="design-eyebrow">{{ siteName }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div
                class="heritage-gallery"
                :style="{ '--photo-count': photoCount }"
            >
                <HeroImage
                    v-for="(_, index) in photoCount"
                    :key="index"
                    v-bind="picture(index)"
                    :priority="index === 0"
                />
            </div>
        </template>
    </section>
</template>
