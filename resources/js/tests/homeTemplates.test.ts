import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, h, type App, type VNode } from 'vue';
import Home from '@/pages/public/Home.vue';
import HomeHero from '@/components/home/HomeHero.vue';
import { homeDesigns } from '@/lib/homeDesigns';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            website: { website_name: 'Test store', home_template: 'boutique' },
            copy: {
                headline: 'Everyday essentials',
                intro: 'Explore our collection.',
            },
        },
    }),
    Head: { render: () => null },
    Link: {
        props: ['href'],
        setup:
            (
                props: { href: string },
                { slots }: { slots: { default: () => VNode[] } },
            ) =>
            () =>
                h('a', { href: props.href }, slots.default()),
    },
}));
vi.mock('@/components/ProductCard.vue', () => ({
    default: { render: () => h('article', 'Product') },
}));
vi.mock('@/components/HomeBanner.vue', () => ({
    default: { render: () => h('section', 'Published banner') },
}));

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});
function mount(previewTemplate?: string, banners: unknown[] = []) {
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp(Home, {
        previewTemplate,
        banners,
        featured: [],
        latest: [],
        categories: [],
    });
    app.mount(root);
    return root;
}
describe('home templates', () => {
    it.each(Object.keys(homeDesigns))(
        'keeps published banner content inside the %s composition',
        (template) => {
            const root = document.createElement('div');
            document.body.append(root);
            app = createApp(HomeHero, {
                template,
                products: [],
                categories: [],
                siteName: 'Test store',
                banner: {
                    id: 1,
                    title: 'Our published campaign',
                    subtitle: 'Our own banner description.',
                    image_url: '/storage/banner.webp',
                    image_alt: 'Campaign photo',
                    link_label: 'Explore our campaign',
                    link_path: '/products',
                },
            });
            app.mount(root);
            expect(root.querySelector('h1')?.textContent).toBe(
                'Our published campaign',
            );
            expect(
                root.querySelector('img[src="/storage/banner.webp"]'),
            ).not.toBeNull();
            expect(root.querySelector('a[href="/products"]')).not.toBeNull();
        },
    );
    it('uses the published selection without showing the preview notice', () => {
        const root = mount();
        expect(root.querySelector('[data-template="boutique"]')).not.toBeNull();
        expect(root.querySelector('.template-preview-note')).toBeNull();
        expect(root.querySelector('h1')?.textContent).toBe(
            'A little more\nyou.',
        );
    });
    it.each([
        'classic',
        'minimal',
        'editorial',
        'spotlight',
        'catalog',
        'boutique',
        'showcase',
        'discovery',
        'magazine',
        'compact',
    ])(
        'renders the admin preview for %s without changing the saved setting',
        (template) => {
            const root = mount(template);
            expect(
                root
                    .querySelector('[data-template]')
                    ?.getAttribute('data-template'),
            ).toBe(template);
            expect(
                root.querySelector('.template-preview-note')?.textContent,
            ).toContain('Your live website is unchanged');
            expect(
                root.querySelector(`[data-composition="${template}"]`),
            ).not.toBeNull();
            expect(root.querySelectorAll('h1')).toHaveLength(1);
            expect(root.textContent).not.toMatch(
                /Pratonton|Pilihan|Simpan|Kembali|Sedang aktif/,
            );
            expect(
                root.querySelector('a[href="/admin/website-settings"]'),
            ).not.toBeNull();
        },
    );
    it('preserves published banners instead of replacing them with the fallback hero', () => {
        const root = mount('editorial', [{ id: 1 }]);
        expect(root.querySelector('section')?.textContent).toBe(
            'Published banner',
        );
        expect(root.querySelector('.hero-layout')).toBeNull();
    });
});
