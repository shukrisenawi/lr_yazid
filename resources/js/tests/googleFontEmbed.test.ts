import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { createApp, nextTick, reactive, h, type App } from 'vue';
import GoogleFontEmbed from '@/components/GoogleFontEmbed.vue';

let app: App | undefined;
const originalFonts = Object.getOwnPropertyDescriptor(document, 'fonts');
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
    vi.useRealTimers();
    if (originalFonts) Object.defineProperty(document, 'fonts', originalFonts);
    else Reflect.deleteProperty(document, 'fonts');
});
describe('typed Google Font embedding', () => {
    it('debounces, deduplicates family requests and cleans up when changing back to presets', async () => {
        vi.useFakeTimers();
        const state = reactive({
            fonts: ['google:Roboto Slab', 'google:Roboto Slab'],
        });
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp({
            render: () =>
                h(GoogleFontEmbed, { fonts: state.fonts, showStatus: true }),
        });
        app.mount(root);
        await nextTick();
        await vi.advanceTimersByTimeAsync(499);
        expect(
            document.head.querySelectorAll('link[data-google-font-embed]'),
        ).toHaveLength(0);
        await vi.advanceTimersByTimeAsync(1);
        const links = document.head.querySelectorAll<HTMLLinkElement>(
            'link[data-google-font-embed]',
        );
        expect(links).toHaveLength(1);
        expect(new URL(links[0].href).searchParams.get('family')).toBe(
            'Roboto Slab',
        );
        state.fonts = ['poppins', 'default'];
        await nextTick();
        expect(
            document.head.querySelectorAll('link[data-google-font-embed]'),
        ).toHaveLength(0);
    });
    it('reports font loading success and network errors with a usable fallback', async () => {
        vi.useFakeTimers();
        const load = vi.fn().mockResolvedValue([{ status: 'loaded' }]);
        Object.defineProperty(document, 'fonts', {
            configurable: true,
            value: { load },
        });
        const state = reactive({ fonts: ['google:Oswald'] });
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp({
            render: () =>
                h(GoogleFontEmbed, { fonts: state.fonts, showStatus: true }),
        });
        app.mount(root);
        await nextTick();
        await vi.advanceTimersByTimeAsync(500);
        document.head
            .querySelector('link[data-google-font-embed]')!
            .dispatchEvent(new Event('load'));
        await vi.advanceTimersByTimeAsync(0);
        expect(load).toHaveBeenCalledWith('400 16px "Oswald"');
        expect(root.textContent).toContain('Google Font loaded');
        state.fonts = ['google:Missing Family'];
        await nextTick();
        await vi.advanceTimersByTimeAsync(500);
        document.head
            .querySelector('link[data-google-font-embed]')!
            .dispatchEvent(new Event('error'));
        await vi.advanceTimersByTimeAsync(0);
        expect(root.textContent).toContain('Unable to load Google Font');
    });
    it('never embeds invalid family names or arbitrary URLs', async () => {
        vi.useFakeTimers();
        const root = document.createElement('div');
        app = createApp(GoogleFontEmbed, {
            fonts: [
                'google:Roboto&family=Bad',
                'https://example.com',
                'google:</style>',
            ],
            showStatus: true,
        });
        app.mount(root);
        await nextTick();
        await vi.advanceTimersByTimeAsync(600);
        expect(
            document.head.querySelectorAll('link[data-google-font-embed]'),
        ).toHaveLength(0);
    });
});
