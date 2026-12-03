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
async function mount(tab: 'branding' | 'design' = 'design') {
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
    if (tab === 'design') {
        root.querySelector<HTMLButtonElement>('#website-design-tab')!.click();
        await nextTick();
    }
    return root;
}
describe('homepage design gallery', () => {
    it('reveals the correct tab for server validation errors', async () => {
        const root = await mount();
        root.querySelector('form')!.dispatchEvent(
            new Event('submit', { bubbles: true, cancelable: true }),
        );
        const options = calls.post.mock.calls[0][1] as {
            onError: (errors: Record<string, string>) => void;
        };
        options.onError({ website_name: 'Website name is required.' });
        await nextTick();
        expect(
            root
                .querySelector('#website-branding-tab')
                ?.getAttribute('aria-selected'),
        ).toBe('true');
        options.onError({
            'template_customizations.executive.font': 'Invalid font.',
        });
        await nextTick();
        expect(
            root
                .querySelector('#website-design-tab')
                ?.getAttribute('aria-selected'),
        ).toBe('true');
    });
    it('opens branding by default and isolates design controls in their own tab', async () => {
        const root = await mount('branding');
        expect(
            root
                .querySelector('#website-branding-tab')
                ?.getAttribute('aria-selected'),
        ).toBe('true');
        expect(
            (root.querySelector('#website-design-panel') as HTMLElement).style
                .display,
        ).toBe('none');
        expect(
            root.querySelector<HTMLFieldSetElement>(
                '#website-design-panel > fieldset',
            )?.disabled,
        ).toBe(true);
        expect(root.querySelectorAll('button[type="submit"]')).toHaveLength(1);
        root.querySelector<HTMLButtonElement>('#website-design-tab')!.click();
        await nextTick();
        expect(
            (root.querySelector('#website-branding-panel') as HTMLElement).style
                .display,
        ).toBe('none');
        expect(
            root.querySelector<HTMLFieldSetElement>(
                '#website-branding-panel > fieldset',
            )?.disabled,
        ).toBe(true);
        expect(
            root.querySelector<HTMLFieldSetElement>(
                '#website-design-panel > fieldset',
            )?.disabled,
        ).toBe(false);
        expect(calls.post).not.toHaveBeenCalled();
    });
    it('keeps branding and style drafts when switching tabs', async () => {
        const root = await mount('branding');
        const name = root.querySelector<HTMLInputElement>(
            '#website-branding-panel input',
        )!;
        name.value = 'Draft store';
        name.dispatchEvent(new Event('input'));
        root.querySelector<HTMLButtonElement>('#website-design-tab')!.click();
        await nextTick();
        const font = root.querySelector('select')!;
        font.value = 'verdana';
        font.dispatchEvent(new Event('change'));
        root.querySelector<HTMLButtonElement>('#website-branding-tab')!.click();
        await nextTick();
        expect(name.value).toBe('Draft store');
        root.querySelector<HTMLButtonElement>('#website-design-tab')!.click();
        await nextTick();
        expect(root.querySelector('select')?.value).toBe('verdana');
        expect(calls.post).not.toHaveBeenCalled();
    });
    it('supports arrow, Home and End keyboard navigation with managed focus', async () => {
        const root = await mount('branding');
        const branding = root.querySelector<HTMLButtonElement>(
            '#website-branding-tab',
        )!;
        const design = root.querySelector<HTMLButtonElement>(
            '#website-design-tab',
        )!;
        branding.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }),
        );
        await nextTick();
        expect(document.activeElement).toBe(design);
        expect(design.tabIndex).toBe(0);
        design.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'Home', bubbles: true }),
        );
        await nextTick();
        expect(document.activeElement).toBe(branding);
        branding.dispatchEvent(
            new KeyboardEvent('keydown', { key: 'End', bubbles: true }),
        );
        await nextTick();
        expect(document.activeElement).toBe(design);
    });
    it('keeps unsaved styles separate when switching templates', async () => {
        const root = await mount();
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
    it('shows thirteen visual choices and English instructions', async () => {
        const root = await mount();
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
        const root = await mount();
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
