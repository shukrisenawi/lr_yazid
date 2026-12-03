import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, h, nextTick, reactive, type App } from 'vue';
import Shipping from '@/pages/admin/Shipping.vue';

const calls = vi.hoisted(() => ({ put: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({
    Head: { render: () => null },
    useForm: (data: Record<string, unknown>) =>
        reactive({ ...data, errors: {}, processing: false, put: calls.put }),
}));
let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.clearAllMocks();
});
function mount(mode: 'minutes' | 'days' | 'date' = 'minutes') {
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp({
        render: () =>
            h(Shipping, {
                settings: {
                    shipping_fee_sen: 1000,
                    shipping_enabled: true,
                    reservation_minutes: 30,
                    reservation_mode: mode,
                    reservation_days: 3,
                    reservation_until: '2026-12-10',
                },
                today: '2026-12-03',
                timezone: 'Asia/Kuala_Lumpur',
            }),
    });
    app.mount(root);
    return root;
}
describe('shipping stock reservation settings', () => {
    it('switches between minutes, days and a fixed expiry date', async () => {
        const root = mount();
        const select = root.querySelector('select')!;
        expect(root.textContent).toContain(
            'Stock reservation duration (minutes)',
        );
        select.value = 'days';
        select.dispatchEvent(new Event('change'));
        await nextTick();
        expect(root.textContent).toContain('Stock reservation duration (days)');
        expect(root.querySelector('input[max="365"]')).not.toBeNull();
        expect(root.querySelector('input[max="120"]')).toBeNull();
        select.value = 'date';
        select.dispatchEvent(new Event('change'));
        await nextTick();
        const date =
            root.querySelector<HTMLInputElement>('input[type="date"]')!;
        expect(date.value).toBe('2026-12-10');
        expect(date.min).toBe('2026-12-03');
        expect(root.textContent).toContain('23:59:59');
        expect(root.textContent).toContain('Asia/Kuala_Lumpur');
        expect(root.querySelector('input[max="365"]')).toBeNull();
    });
    it.each(['days', 'date'] as const)('submits the %s settings', (mode) => {
        const root = mount(mode);
        root.querySelector('form')!.dispatchEvent(
            new Event('submit', { bubbles: true, cancelable: true }),
        );
        expect(calls.put).toHaveBeenCalledWith('/admin/shipping');
    });
});
