import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, h, nextTick, reactive, type App, type VNode } from 'vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { homeDesigns, resolveStorefrontTemplate } from '@/lib/homeDesigns';

const state = vi.hoisted(() => ({
    component: 'public/Products',
    props: {
        previewTemplate: null as string | null,
        website: {
            home_template: 'classic',
            website_name: 'Test store',
            footer_information: 'Our store.',
            social_links: [],
            contact_email: null,
            contact_phone: null,
            address: null,
        },
        copy: {
            home: 'Home',
            account: 'My account',
            login: 'Sign in',
            register: 'Create account',
        },
        auth: { user: null },
        footerPages: [],
    },
}));
vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');
    return {
        usePage: () => reactive(state),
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
    };
});
vi.mock('@/components/WebsiteHead.vue', () => ({
    default: { render: () => null },
}));
vi.mock('@/components/BrandLogo.vue', () => ({
    default: { render: () => null },
}));
vi.mock('@/components/FloatingCart.vue', () => ({
    default: { render: () => null },
}));
vi.mock('@/components/ui/sonner', () => ({ Toaster: { render: () => null } }));

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    state.props.previewTemplate = null;
});
function mount(component: string, template: string) {
    state.component = component;
    state.props.website.home_template = template;
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp({
        render: () =>
            h(PublicLayout, null, {
                default: () => h('div', 'Shopping content'),
            }),
    });
    app.mount(root);
    return root;
}
describe.each([
    'public/Home',
    'public/Products',
    'public/Product',
    'public/Cart',
])('published design on %s', (component) => {
    it.each(Object.keys(homeDesigns))(
        'applies %s on direct page load',
        (template) => {
            const root = mount(component, template);
            expect(
                root
                    .querySelector('.storefront')
                    ?.getAttribute('data-home-template'),
            ).toBe(template);
            expect(
                root
                    .querySelector('.storefront')
                    ?.getAttribute('data-template'),
            ).toBe(template);
            expect(root.textContent).toContain('Shopping content');
        },
    );
});
describe('storefront theme resolution', () => {
    it('updates the theme when the published setting changes during navigation', async () => {
        const root = mount('public/Products', 'minimal');
        reactive(state).props.website.home_template = 'boutique';
        await nextTick();
        expect(
            root
                .querySelector('.storefront')
                ?.getAttribute('data-home-template'),
        ).toBe('boutique');
    });
    it('keeps the server-authorized preview and exit controls across shopping navigation', async () => {
        state.props.previewTemplate = 'spotlight';
        const root = mount('public/Home', 'minimal');
        for (const page of [
            'public/Home',
            'public/Products',
            'public/Product',
            'public/Cart',
        ]) {
            reactive(state).component = page;
            await nextTick();
            expect(
                root
                    .querySelector('.storefront')
                    ?.getAttribute('data-home-template'),
            ).toBe('spotlight');
            expect(
                root.querySelector('.template-preview-note')?.textContent,
            ).toContain('Your live website is unchanged');
            expect(
                root.querySelector('a[href="/?home_template=live"]')
                    ?.textContent,
            ).toContain('Exit preview');
        }
        reactive(state).props.previewTemplate = null;
        await nextTick();
        expect(
            root
                .querySelector('.storefront')
                ?.getAttribute('data-home-template'),
        ).toBe('minimal');
        expect(root.querySelector('.template-preview-note')).toBeNull();
    });
    it('falls back safely and leaves unrelated pages untouched', () => {
        expect(resolveStorefrontTemplate('public/Products', 'unknown')).toBe(
            'classic',
        );
        expect(resolveStorefrontTemplate('public/Cart', undefined)).toBe(
            'classic',
        );
        expect(resolveStorefrontTemplate('public/Product', '__proto__')).toBe(
            'classic',
        );
        expect(
            resolveStorefrontTemplate('public/Products', 'minimal', 'unknown'),
        ).toBe('minimal');
        expect(
            resolveStorefrontTemplate('public/Checkout', 'boutique'),
        ).toBeUndefined();
        expect(
            resolveStorefrontTemplate('admin/website/Settings', 'boutique'),
        ).toBeUndefined();
    });
});
