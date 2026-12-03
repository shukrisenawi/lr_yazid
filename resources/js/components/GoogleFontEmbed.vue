<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { googleFontFamily, googleFontUrl } from '@/lib/templateCustomization';

const props = defineProps<{
    fonts: (string | null | undefined)[];
    showStatus?: boolean;
}>();
const mounted = ref(false);
const status = ref<'idle' | 'loading' | 'loaded' | 'error'>('idle');
const families = computed(() =>
    [
        ...new Set(
            props.fonts
                .map(googleFontFamily)
                .filter((family): family is string => !!family),
        ),
    ].sort(),
);
onMounted(() => {
    mounted.value = true;
});
watch(
    () => (mounted.value ? families.value.join('|') : ''),
    (selection, _previous, onCleanup) => {
        if (!selection || typeof document === 'undefined') {
            status.value = 'idle';
            return;
        }
        status.value = 'loading';
        let active = true;
        const links: HTMLLinkElement[] = [];
        let timeout: ReturnType<typeof setTimeout> | undefined;
        // Do not issue a request for every keystroke in the editor.
        const debounce = setTimeout(
            () => {
                timeout = setTimeout(() => {
                    if (active) status.value = 'error';
                }, 15000);
                const loads = selection.split('|').map(
                    (family) =>
                        new Promise<boolean>((resolve) => {
                            const link = document.createElement('link');
                            link.rel = 'stylesheet';
                            link.href = googleFontUrl(family);
                            link.dataset.googleFontEmbed = family;
                            link.onload = async () => {
                                try {
                                    const faces = await document.fonts.load(
                                        `400 16px "${family}"`,
                                    );
                                    resolve(
                                        faces.length > 0 &&
                                            faces.every(
                                                (face) =>
                                                    face.status === 'loaded',
                                            ),
                                    );
                                } catch {
                                    resolve(false);
                                }
                            };
                            link.onerror = () => resolve(false);
                            links.push(link);
                            document.head.append(link);
                        }),
                );
                void Promise.all(loads).then((results) => {
                    if (!active) return;
                    clearTimeout(timeout);
                    status.value = results.every(Boolean) ? 'loaded' : 'error';
                });
            },
            props.showStatus ? 500 : 0,
        );
        onCleanup(() => {
            active = false;
            clearTimeout(debounce);
            clearTimeout(timeout);
            for (const link of links) {
                link.onload = null;
                link.onerror = null;
                link.remove();
            }
        });
    },
    { immediate: true },
);
</script>
<template>
    <p
        v-if="showStatus && status !== 'idle'"
        role="status"
        class="mt-3 text-xs leading-relaxed"
        :class="
            status === 'error'
                ? 'text-amber-800 dark:text-amber-300'
                : 'text-muted-foreground'
        "
    >
        <template v-if="status === 'loading'">Loading Google Font…</template>
        <template v-else-if="status === 'loaded'"
            >Google Font loaded. The preview uses your selected font.</template
        >
        <template v-else
            >Unable to load Google Font. Check the family name and your
            connection. A fallback font is used while it is
            unavailable.</template
        >
    </p>
</template>
