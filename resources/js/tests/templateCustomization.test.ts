import { afterEach, describe, expect, it } from 'vite-plus/test';
import { createApp, h, nextTick, reactive, type App } from 'vue';
import { readFileSync } from 'node:fs';
import TemplateStyleEditor from '@/components/TemplateStyleEditor.vue';
import StorefrontCustomization from '@/components/StorefrontCustomization.vue';
import {
    customizationCss,
    googleFontOptions,
    googleFontFamily,
    googleFontUrl,
    fontStack,
    type FontKey,
    type TemplateCustomization,
} from '@/lib/templateCustomization';
const googleFontsCss = readFileSync('resources/css/google-fonts.css', 'utf8');

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});
describe('template customization CSS', () => {
    it('accepts typed family names and safely encodes the Google embed URL', () => {
        expect(googleFontFamily('google:Roboto  Slab ')).toBe('Roboto Slab');
        expect(fontStack('google:Roboto Slab')).toBe(
            '"Roboto Slab", sans-serif',
        );
        const url = new URL(googleFontUrl('Roboto Slab'));
        expect(url.origin).toBe('https://fonts.googleapis.com');
        expect(url.searchParams.get('family')).toBe('Roboto Slab');
        expect(url.searchParams.get('display')).toBe('swap');
        expect(
            customizationCss('executive', { font: 'google:Roboto Slab' }),
        ).toContain('--custom-body-font:"Roboto Slab", sans-serif');
        for (const value of [
            'google:',
            'google:Roboto&family=Evil',
            'google:</style>',
            'google:https://evil.test',
            `google:${'A'.repeat(101)}`,
        ]) {
            expect(googleFontFamily(value)).toBeNull();
            expect(fontStack(value)).toBe('');
        }
    });
    it.each(Object.entries(googleFontOptions))(
        'supports Google Font %s on body and headings',
        (key, font) => {
            const css = customizationCss('executive', {
                font: key as FontKey,
                heading_font: key as FontKey,
            });
            expect(css).toContain(`--custom-body-font:${font.stack}`);
            expect(css).toContain(`--home-heading-font:${font.stack}`);
            expect(googleFontsCss).toContain(`font-family: '${font.label}'`);
        },
    );
    it('ships real self-hosted WOFF2 files and avoids external font URLs', () => {
        expect(googleFontsCss).not.toMatch(/url\(['"]?https?:/);
        const files = [...googleFontsCss.matchAll(/url\('([^']+)'\)/g)].map(
            (match) => match[1],
        );
        expect(files).toHaveLength(14);
        for (const file of files) {
            expect(
                readFileSync(`resources/css/${file}`).subarray(0, 4).toString(),
            ).toBe('wOF2');
        }
    });
    it('leaves defaults and unrelated pages untouched', () => {
        expect(customizationCss('executive', {})).toBe('');
        expect(customizationCss(undefined, { radius: 12 })).toBe('');
        expect(customizationCss('unknown', { radius: 12 })).toBe('');
        expect(customizationCss('__proto__', { radius: 12 })).toBe('');
    });
    it('applies safe fonts, square corners and separate light/dark tokens', () => {
        const css = customizationCss('original', {
            font: 'arial',
            heading_font: 'georgia',
            radius: 0,
            light: { background: '#abcdef' },
            dark: { text: '#fedcba' },
        });
        expect(css).toContain(
            '--custom-body-font:Arial, Helvetica, sans-serif!important',
        );
        expect(css).toContain('--home-heading-font:Georgia');
        expect(css).toContain('--home-radius:0px');
        expect(css).toContain(':root:not(.dark)');
        expect(css).toContain('.dark .storefront');
        expect(css).toContain('--home-bg:#abcdef');
        expect(css).toContain('--home-ink:#fedcba');
        expect(css).toContain('.home-design');
    });
    it('ignores unsafe values even if validation was bypassed', () => {
        expect(
            customizationCss('executive', {
                font: 'evil',
                radius: -1,
                light: {
                    text: '</style><script>alert(1)</script>',
                    background: 'url(evil)',
                },
            } as unknown as TemplateCustomization),
        ).toBe('');
    });
    it('renders a real stylesheet as text, not injected HTML', () => {
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp(StorefrontCustomization, {
            template: 'executive',
            customization: { radius: 16 },
        });
        app.mount(root);
        expect(root.querySelector('style')?.textContent).toContain(
            '--home-radius:16px',
        );
    });
});
describe('template style editor', () => {
    it('lets the admin type an unlisted Google Font name for body and headings', async () => {
        const state = reactive<{ value: TemplateCustomization }>({ value: {} });
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp({
            render: () =>
                h(TemplateStyleEditor, {
                    templateName: 'Executive',
                    modelValue: state.value,
                    'onUpdate:modelValue': (value: TemplateCustomization) => {
                        state.value = value;
                    },
                }),
        });
        app.mount(root);
        const selects = root.querySelectorAll('select');
        for (const select of [selects[0], selects[1]]) {
            select.value = 'google:';
            select.dispatchEvent(new Event('change'));
            await nextTick();
        }
        const inputs =
            root.querySelectorAll<HTMLInputElement>('input[type=text]');
        inputs[0].value = 'Roboto Slab';
        inputs[0].dispatchEvent(new Event('input'));
        await nextTick();
        inputs[1].value = 'Oswald';
        inputs[1].dispatchEvent(new Event('input'));
        await nextTick();
        expect(state.value.font).toBe('google:Roboto Slab');
        expect(state.value.heading_font).toBe('google:Oswald');
        expect(
            (root.querySelector('[aria-label="Style preview"]') as HTMLElement)
                .style.fontFamily,
        ).toContain('Roboto Slab');
    });
    it('groups Google Fonts separately and previews a selected font', async () => {
        const state = reactive<{ value: TemplateCustomization }>({ value: {} });
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp({
            render: () =>
                h(TemplateStyleEditor, {
                    templateName: 'Executive',
                    modelValue: state.value,
                    'onUpdate:modelValue': (value: TemplateCustomization) => {
                        state.value = value;
                    },
                }),
        });
        app.mount(root);
        expect(
            root.querySelectorAll('optgroup[label="Google Fonts"] option'),
        ).toHaveLength(20);
        const body = root.querySelector('select')!;
        body.value = 'poppins';
        body.dispatchEvent(new Event('change'));
        await nextTick();
        expect(state.value.font).toBe('poppins');
        expect(
            (root.querySelector('[aria-label="Style preview"]') as HTMLElement)
                .style.fontFamily,
        ).toContain('Poppins');
    });
    it('edits typography, radius and independent colors, warns about contrast and resets', async () => {
        const state = reactive<{ value: TemplateCustomization }>({ value: {} });
        const root = document.createElement('div');
        document.body.append(root);
        app = createApp({
            render: () =>
                h(TemplateStyleEditor, {
                    modelValue: state.value,
                    templateName: 'Executive',
                    'onUpdate:modelValue': (updated: TemplateCustomization) => {
                        state.value = updated;
                    },
                }),
        });
        app.mount(root);
        const selects = root.querySelectorAll('select');
        selects[0].value = 'georgia';
        selects[0].dispatchEvent(new Event('change'));
        await nextTick();
        expect(state.value.font).toBe('georgia');
        selects[2].value = '0';
        selects[2].dispatchEvent(new Event('change'));
        await nextTick();
        expect(state.value.radius).toBe(0);
        const inputs =
            root.querySelectorAll<HTMLInputElement>('input[type=color]');
        inputs[0].value = '#ffffff';
        inputs[0].dispatchEvent(new Event('input'));
        await nextTick();
        inputs[1].value = '#ffffff';
        inputs[1].dispatchEvent(new Event('input'));
        await nextTick();
        expect(state.value.light?.background).toBe('#ffffff');
        expect(root.textContent).toContain('Low contrast');
        selects[3].value = 'dark';
        selects[3].dispatchEvent(new Event('change'));
        await nextTick();
        inputs[0].value = '#112233';
        inputs[0].dispatchEvent(new Event('input'));
        await nextTick();
        expect(state.value.dark?.background).toBe('#112233');
        expect(state.value.light?.background).toBe('#ffffff');
        [...root.querySelectorAll('button')]
            .find(
                (button) =>
                    button.textContent?.trim() === 'Reset this template',
            )!
            .click();
        await nextTick();
        expect(state.value).toEqual({});
    });
});
