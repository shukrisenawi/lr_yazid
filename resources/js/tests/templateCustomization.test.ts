import { afterEach, describe, expect, it } from 'vite-plus/test';
import { createApp, h, nextTick, reactive, type App } from 'vue';
import TemplateStyleEditor from '@/components/TemplateStyleEditor.vue';
import StorefrontCustomization from '@/components/StorefrontCustomization.vue';
import {
    customizationCss,
    type TemplateCustomization,
} from '@/lib/templateCustomization';

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});
describe('template customization CSS', () => {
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
