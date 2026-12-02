import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, h, nextTick, reactive, type App } from 'vue';
import FloatingCart from '@/components/FloatingCart.vue';

const page = reactive({
    props: { cartCount: 2, auth: { user: { role: 'customer' } } },
});
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    Link: {
        setup: (_: unknown, { attrs, slots }: any) => () =>
            h('a', attrs, slots.default?.()),
    },
}));

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    page.props.cartCount = 2;
    page.props.auth.user.role = 'customer';
});

function mount() {
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp(FloatingCart);
    app.mount(root);
    return root;
}

describe('floating shopping cart', () => {
    it.each(['customer', 'vip'])('shows the cart for %s members', (role) => {
        page.props.auth.user.role = role;
        const link = mount().querySelector('a');
        expect(link?.getAttribute('href')).toBe('/cart');
        expect(link?.getAttribute('aria-label')).toBe(
            'View cart (2 items) and checkout',
        );
        expect(link?.textContent?.trim()).toBe('2');
    });

    it('hides the cart for administrators', () => {
        page.props.auth.user.role = 'admin';
        expect(mount().querySelector('a')).toBeNull();
    });

    it('updates the badge and keeps the cart accessible when emptied', async () => {
        const root = mount();
        page.props.cartCount = 3;
        await nextTick();
        expect(root.querySelector('a')?.textContent?.trim()).toBe('3');
        page.props.cartCount = 0;
        await nextTick();
        expect(root.querySelector('a')?.getAttribute('href')).toBe('/cart');
        expect(root.querySelector('[aria-label="0 items in cart"]')).toBeNull();
    });
});
