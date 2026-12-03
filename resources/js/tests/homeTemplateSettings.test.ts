import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, h, nextTick, type App, type VNode } from 'vue';
import Settings from '@/pages/admin/website/Settings.vue';
import { homeDesigns } from '@/lib/homeDesigns';

const calls = vi.hoisted(() => ({ post: vi.fn() }));
vi.mock('@inertiajs/vue3', async () => {
    const { reactive } = await import('vue');
    return {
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
        usePage: () => ({
            props: { website: { logo_url: null, favicon_url: null } },
        }),
        useForm: (data: Record<string, unknown>) =>
            reactive({
                ...data,
                errors: {},
                processing: false,
                post: calls.post,
                transform() {
                    return this;
                },
            }),
    };
});
vi.mock('@/components/ImageUpload.vue', () => ({
    default: { render: () => null },
}));
let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.clearAllMocks();
});
function mount() {
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp(Settings, {
        settings: {
            home_template: 'executive',
            website_name: 'Test store',
            contact_email: null,
            contact_phone: null,
            address: null,
            footer_information: 'Our store.',
            social_links: [],
            version: 1,
        },
        homeTemplates: Object.fromEntries(
            Object.entries(homeDesigns).map(([key, design]) => [
                key,
                { name: key, description: design.intro },
            ]),
        ),
    });
    app.mount(root);
    return root;
}
describe('homepage design gallery', () => {
    it('keeps unsaved styles separate when switching templates', async () => {
        const root = mount();
        const font = root.querySelector('select')!;
        font.value = 'georgia';
        font.dispatchEvent(new Event('change'));
        await nextTick();
        root.querySelector<HTMLInputElement>(
            'input[value="corporate"]',
        )!.click();
        await nextTick();
        expect(root.querySelector('select')?.value).toBe('default');
        root.querySelector<HTMLInputElement>(
            'input[value="executive"]',
        )!.click();
        await nextTick();
        expect(root.querySelector('select')?.value).toBe('georgia');
        expect(calls.post).not.toHaveBeenCalled();
    });
    it('shows thirteen visual choices and English instructions', () => {
        const root = mount();
        expect(
            root.querySelectorAll('input[name="home_template"]'),
        ).toHaveLength(13);
        expect(
            root.querySelectorAll('img[src^="/images/home-templates/"]'),
        ).toHaveLength(13);
        expect(root.textContent).toContain('Homepage design');
        expect(root.textContent).toContain('Currently live');
        expect(root.textContent).not.toMatch(
            /Pratonton|Simpan|Pilihan|Sedang aktif/,
        );
    });
    it('previews the selected template without publishing, then saves on submission', async () => {
        const root = mount();
        root.querySelector<HTMLInputElement>('input[value="brand"]')!.click();
        await nextTick();
        expect(calls.post).not.toHaveBeenCalled();
        expect(
            root.querySelector('a[href="/?home_template=brand"]'),
        ).not.toBeNull();
        root.querySelector('form')!.dispatchEvent(
            new Event('submit', { bubbles: true, cancelable: true }),
        );
        expect(calls.post).toHaveBeenCalledWith(
            '/admin/website-settings',
            expect.objectContaining({
                forceFormData: true,
                preserveScroll: true,
            }),
        );
    });
});
