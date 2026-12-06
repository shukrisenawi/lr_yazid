import { afterEach, describe, expect, it } from 'vite-plus/test';
import { createApp, h, nextTick, ref, type App } from 'vue';
import RichTextEditor from '@/components/RichTextEditor.vue';

let app: App | undefined;
afterEach(() => {
    app?.unmount();
    document.body.innerHTML = '';
});

async function mount(allowHtml = true) {
    const content = ref('<p>Original <strong>content</strong>.</p>');
    const root = document.createElement('div');
    document.body.append(root);
    app = createApp({
        render: () =>
            h(RichTextEditor, {
                modelValue: content.value,
                label: 'Content',
                allowHtml,
                'onUpdate:modelValue': (value) => (content.value = value),
            }),
    });
    app.mount(root);
    await nextTick();
    return { root, content };
}

async function click(root: HTMLElement, text: string) {
    const button = [...root.querySelectorAll('button')].find(
        (item) => item.textContent?.trim() === text,
    );
    expect(button).toBeDefined();
    button!.click();
    await nextTick();
}

describe('HTML source editor', () => {
    it('keeps source editing opt-in', async () => {
        const { root } = await mount(false);
        expect(root.textContent).not.toContain('Kod HTML');
        expect(root.querySelector('textarea')).toBeNull();
    });

    it('emits raw HTML immediately and preserves it across preview and mode changes', async () => {
        const { root, content } = await mount();
        await click(root, 'Kod HTML');
        const input = root.querySelector('textarea')!;
        expect(input.value).toBe(content.value);
        expect(input.getAttribute('aria-label')).toBe('Content (HTML)');
        const html =
            '<section><h2>HTML heading</h2><p><strong>HTML content</strong></p></section>';
        input.value = html;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        await nextTick();
        expect(content.value).toBe(html);
        expect(root.querySelector('input[type="file"]')).toBeNull();
        await click(root, 'Preview');
        expect(root.querySelector('.rich-content h2')?.textContent).toBe(
            'HTML heading',
        );
        expect(content.value).toBe(html);
        await click(root, 'Edit content');
        expect(root.querySelector('textarea')?.value).toBe(html);
        await click(root, 'Editor biasa');
        expect(
            root.querySelector('[contenteditable="true"] strong')?.textContent,
        ).toBe('HTML content');
        expect(content.value).toBe(html);
        await click(root, 'Kod HTML');
        expect(root.querySelector('textarea')?.value).toBe(html);
    });

    it('reflects server updates in source mode without emitting stale content', async () => {
        const { root, content } = await mount();
        await click(root, 'Kod HTML');
        content.value = '<p>Saved and sanitized content</p>';
        await nextTick();
        expect(root.querySelector('textarea')?.value).toBe(content.value);
        await click(root, 'Preview');
        expect(root.querySelector('.rich-content')?.textContent).toBe(
            'Saved and sanitized content',
        );
    });
});
