<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Search } from '@lucide/vue';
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
    () => homeDesigns[props.template] ?? homeDesigns.classic,
);
const photos = computed(() =>
    props.products.filter((product) => product.images[0]),
);
const picture = (index: number) => {
    const product = photos.value[index % (photos.value.length || 1)];
    if (index === 0 && props.banner)
        return {
            src: props.banner.image_url,
            alt: props.banner.image_alt || props.banner.title,
            href: props.banner.link_path || undefined,
            caption: props.banner.title,
        };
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
          };
};
const content = computed(() => ({
    headline: props.banner?.title ?? design.value.headline,
    intro: props.banner ? props.banner.subtitle : design.value.intro,
    label: props.banner
        ? (props.banner.link_label ?? '')
        : 'Shop the collection',
    href: props.banner ? (props.banner.link_path ?? '') : '/products',
}));
</script>
<template>
    <section
        class="design-hero"
        :class="`hero-${template}`"
        :data-composition="template"
        :aria-label="design.label"
    >
        <template v-if="template === 'classic'">
            <div class="hero-classic-copy">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div class="classic-mosaic">
                <HeroImage v-bind="picture(0)" priority class="mosaic-main" />
                <HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                    class="mosaic-small"
                />
                <span class="mosaic-note"
                    >{{ siteName }}<br />Everyday, thoughtfully selected.</span
                >
            </div>
        </template>
        <template v-else-if="template === 'minimal'">
            <div class="minimal-intro">
                <HeroCopy v-bind="content" /><span class="minimal-side"
                    >{{ siteName }}<br />A considered collection.</span
                >
            </div>
            <div class="minimal-triptych">
                <HeroImage
                    v-for="(_, i) in Math.max(1, Math.min(3, photos.length))"
                    :key="i"
                    v-bind="picture(i)"
                    :priority="i === 0"
                />
            </div>
        </template>
        <template v-else-if="template === 'editorial'">
            <div class="journal-cover">
                <span class="journal-overline"
                    >{{ siteName }} / The Journal</span
                ><HeroImage v-bind="picture(0)" priority /><span
                    class="journal-caption"
                    >A closer look at the everyday.</span
                >
            </div>
            <div class="journal-story">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" />
                <div v-if="photos.length > 1" class="journal-footnote">
                    <img
                        :src="picture(1).src"
                        :alt="picture(1).alt"
                        width="120"
                        height="120"
                    />
                    <p>Thoughtfully selected.<br />Personally connected.</p>
                </div>
            </div>
        </template>
        <template v-else-if="template === 'spotlight'">
            <HeroImage
                v-bind="{ ...picture(0), href: undefined, caption: undefined }"
                priority
                class="cinema-backdrop"
            />
            <div class="cinema-content">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <Link
                v-if="picture(0).href"
                :href="picture(0).href!"
                class="cinema-caption"
                >{{ picture(0).caption }}<ArrowRight :size="18"
            /></Link>
        </template>
        <template v-else-if="template === 'catalog'">
            <nav class="market-directory" aria-label="Shop by category">
                <h2>Shop by category</h2>
                <Link
                    v-for="category in categories.slice(0, 5)"
                    :key="category.id"
                    :href="`/products?category=${category.id}`"
                    >{{ category.name }}<ArrowRight :size="16" /></Link
                ><Link href="/products"
                    >All products<ArrowRight :size="16"
                /></Link>
            </nav>
            <div class="market-feature">
                <div>
                    <span class="design-eyebrow">{{ design.label }}</span
                    ><HeroCopy v-bind="content" />
                </div>
                <HeroImage v-bind="picture(0)" priority />
            </div>
        </template>
        <template v-else-if="template === 'boutique'">
            <div class="atelier-copy">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" /><span class="atelier-signature">{{
                    siteName
                }}</span>
            </div>
            <div class="atelier-portrait">
                <div class="atelier-orbit" aria-hidden="true"></div>
                <HeroImage v-bind="picture(0)" priority /><span
                    class="atelier-seal"
                    >The<br />personal<br />edit.</span
                >
            </div>
        </template>
        <template v-else-if="template === 'showcase'">
            <div class="gallery-top">
                <span>{{ siteName }} / Objects for living</span
                ><span>Explore the collection ↓</span>
            </div>
            <HeroCopy v-bind="content" />
            <div class="gallery-stage">
                <span class="gallery-index" aria-hidden="true">01</span
                ><HeroImage v-bind="picture(0)" priority /><HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                    class="gallery-secondary"
                />
            </div>
        </template>
        <template v-else-if="template === 'discovery'">
            <div class="greenhouse-copy">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" />
            </div>
            <div class="greenhouse-collage">
                <HeroImage v-bind="picture(0)" priority /><HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                />
                <div class="greenhouse-note">
                    <span>Good things<br />live here.</span
                    ><ArrowRight :size="32" aria-hidden="true" />
                </div>
            </div>
        </template>
        <template v-else-if="template === 'magazine'">
            <div class="magazine-masthead">
                <span>{{ siteName }}</span
                ><span>The Daily Edit</span
                ><span>Objects. Ideas. Everyday.</span>
            </div>
            <div class="magazine-cover">
                <div class="magazine-lead">
                    <span class="design-eyebrow">{{ design.label }}</span
                    ><HeroCopy v-bind="content" />
                </div>
                <HeroImage v-bind="picture(0)" priority />
                <div class="magazine-sidebar">
                    <HeroImage v-if="photos.length > 1" v-bind="picture(1)" />
                    <p>A fresh perspective on the things you use every day.</p>
                    <Link href="/products"
                        >Explore all products <ArrowRight :size="16"
                    /></Link>
                </div>
            </div>
        </template>
        <template v-else-if="template === 'go_signature'">
            <div class="signature-copy">
                <span class="design-eyebrow">{{ design.label }}</span>
                <HeroCopy v-bind="content" />
            </div>
            <div class="signature-scene">
                <HeroImage
                    v-bind="picture(0)"
                    priority
                    class="signature-main"
                />
                <HeroImage
                    v-if="photos.length > 1"
                    v-bind="picture(1)"
                    class="signature-side"
                />
                <div class="signature-brand">
                    <img
                        :src="'/images/brand/go-csiti.webp'"
                        alt="GO CSITI"
                        width="180"
                        height="180"
                    />
                </div>
            </div>
        </template>
        <template v-else-if="template === 'go_runway'">
            <div class="runway-copy">
                <span class="design-eyebrow">{{ design.label }}</span>
                <HeroCopy v-bind="content" />
            </div>
            <div class="runway-stage">
                <span class="runway-wordmark" aria-hidden="true">GO</span>
                <HeroImage
                    v-bind="picture(0)"
                    priority
                    class="runway-portrait"
                />
            </div>
            <nav class="runway-rail" aria-label="The GO selection">
                <h2>The GO selection</h2>
                <Link
                    v-for="(product, index) in products.slice(0, 3)"
                    :key="product.id"
                    :href="`/products/${product.slug}`"
                >
                    <span class="runway-number">{{
                        String(index + 1).padStart(2, '0')
                    }}</span>
                    <span
                        >{{ product.name
                        }}<small>{{
                            money(product.current_price_sen)
                        }}</small></span
                    >
                    <ArrowRight :size="17" aria-hidden="true" />
                </Link>
                <Link v-if="!products.length" href="/products"
                    >Explore the collection <ArrowRight :size="17"
                /></Link>
            </nav>
        </template>
        <template v-else-if="template === 'compact'">
            <div class="quick-intro">
                <span class="design-eyebrow">{{ design.label }}</span
                ><HeroCopy v-bind="content" />
                <form action="/products" method="get" class="quick-search">
                    <label for="home-product-search"
                        >What are you looking for?</label
                    >
                    <div>
                        <Search :size="20" aria-hidden="true" /><input
                            id="home-product-search"
                            name="search"
                            type="search"
                            placeholder="Search products"
                            maxlength="100"
                        /><button type="submit">
                            Search<ArrowRight :size="16" />
                        </button>
                    </div>
                </form>
            </div>
            <div class="quick-picks">
                <HeroImage
                    v-if="banner"
                    v-bind="picture(0)"
                    priority
                    class="quick-banner-image"
                />
                <h2>Start with a favourite</h2>
                <Link
                    v-for="product in products.slice(0, 3)"
                    :key="product.id"
                    :href="`/products/${product.slug}`"
                    ><img
                        v-if="product.images[0]"
                        :src="product.images[0].url"
                        :alt="product.name"
                        width="100"
                        height="100" /><span
                        >{{ product.name
                        }}<small>{{
                            money(product.current_price_sen)
                        }}</small></span
                    ><ArrowRight :size="20"
                /></Link>
                <p v-if="!products.length">
                    New favourites are on their way. Explore the store for more.
                </p>
            </div>
        </template>
    </section>
</template>
