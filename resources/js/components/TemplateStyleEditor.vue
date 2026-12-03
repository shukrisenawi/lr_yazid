<script setup lang="ts">
import { computed, ref, type CSSProperties } from 'vue';
import {
    colorOptions,
    fontStack,
    systemFontOptions,
    googleFontOptions,
    type ColorKey,
    type FontKey,
    type TemplateCustomization,
} from '@/lib/templateCustomization';
import GoogleFontEmbed from './GoogleFontEmbed.vue';
import '../../css/google-fonts.css';
const model = defineModel<TemplateCustomization>({ default: () => ({}) });
defineProps<{ templateName: string }>();
const mode = ref<'light' | 'dark'>('light');
const colors = computed(() => model.value[mode.value] ?? {});
function setFont(field: 'font' | 'heading_font', event: Event) {
    model.value = {
        ...model.value,
        [field]: (event.target as HTMLSelectElement).value as FontKey,
    };
}
function setGoogleFont(field: 'font' | 'heading_font', event: Event) {
    const name = (event.target as HTMLInputElement).value.trimStart();
    model.value = { ...model.value, [field]: `google:${name}` };
}
function setColor(key: ColorKey, value: string | null) {
    model.value = {
        ...model.value,
        [mode.value]: { ...colors.value, [key]: value },
    };
}
function setRadius(event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    model.value = {
        ...model.value,
        radius: value === '' ? null : Number(value),
    };
}
const sampleStyle = computed<CSSProperties>(() => ({
    background:
        colors.value.background ??
        (mode.value === 'dark' ? '#17232f' : '#f6f8fb'),
    color: colors.value.text ?? (mode.value === 'dark' ? '#ecf1f6' : '#1b3048'),
    borderColor:
        colors.value.border ?? (mode.value === 'dark' ? '#4a5d70' : '#d6dee8'),
    borderRadius: `${model.value.radius ?? 4}px`,
    fontFamily: fontStack(model.value.font) || 'inherit',
}));
const sampleAccent = computed(
    () =>
        colors.value.accent ?? (mode.value === 'dark' ? '#bfd2e8' : '#193e68'),
);
const sampleAccentText = computed(
    () =>
        colors.value.accent_text ??
        (mode.value === 'dark' ? '#20374e' : '#f8faff'),
);
function contrast(a: string, b: string) {
    const luminance = (color: string) =>
        color
            .slice(1)
            .match(/.{2}/g)!
            .map((v) => {
                const channel = parseInt(v, 16) / 255;
                return channel <= 0.04045
                    ? channel / 12.92
                    : ((channel + 0.055) / 1.055) ** 2.4;
            })
            .reduce(
                (sum, channel, index) =>
                    sum + channel * [0.2126, 0.7152, 0.0722][index],
                0,
            );
    const first = luminance(a),
        second = luminance(b);
    return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
}
const lowContrast = computed(() => {
    const { text, background, accent, accent_text: accentText } = colors.value;
    return !!(
        (text && background && contrast(text, background) < 4.5) ||
        (accent && accentText && contrast(accent, accentText) < 4.5)
    );
});
</script>
<template>
    <fieldset class="mt-6 min-w-0 rounded-lg border p-5">
        <legend class="px-2 font-semibold">Customize {{ templateName }}</legend>
        <p class="text-sm leading-relaxed text-muted-foreground">
            Styles are saved separately for each template. Leave a setting on
            default to keep its original design. Choose a preset or select “Type
            a Google Font…” to enter any Google Font family name.
        </p>
        <div class="mt-5 grid gap-5 sm:grid-cols-3">
            <label class="grid gap-2 text-sm"
                >Body font
                <select
                    :value="
                        model.font?.startsWith('google:')
                            ? 'google:'
                            : (model.font ?? 'default')
                    "
                    class="min-w-0 rounded-md border bg-background p-2.5"
                    @change="setFont('font', $event)"
                >
                    <option value="google:">Type a Google Font…</option>
                    <optgroup label="Google Fonts">
                        <option
                            v-for="(font, key) in googleFontOptions"
                            :key="key"
                            :value="key"
                        >
                            {{ font.label }}
                        </option>
                    </optgroup>
                    <optgroup label="Default & system fonts">
                        <option
                            v-for="(font, key) in systemFontOptions"
                            :key="key"
                            :value="key"
                        >
                            {{ font.label }}
                        </option>
                    </optgroup>
                </select>
            </label>
            <label class="grid gap-2 text-sm"
                >Heading font
                <select
                    :value="
                        model.heading_font?.startsWith('google:')
                            ? 'google:'
                            : (model.heading_font ?? 'default')
                    "
                    class="min-w-0 rounded-md border bg-background p-2.5"
                    @change="setFont('heading_font', $event)"
                >
                    <option value="google:">Type a Google Font…</option>
                    <optgroup label="Google Fonts">
                        <option
                            v-for="(font, key) in googleFontOptions"
                            :key="key"
                            :value="key"
                        >
                            {{ font.label }}
                        </option>
                    </optgroup>
                    <optgroup label="Default & system fonts">
                        <option
                            v-for="(font, key) in systemFontOptions"
                            :key="key"
                            :value="key"
                        >
                            {{ font.label }}
                        </option>
                    </optgroup>
                </select>
            </label>
            <label class="grid gap-2 text-sm"
                >Corner radius
                <select
                    :value="model.radius ?? ''"
                    class="min-w-0 rounded-md border bg-background p-2.5"
                    @change="setRadius"
                >
                    <option value="">Template default</option>
                    <option
                        v-for="radius in [0, 4, 8, 12, 16, 24, 32]"
                        :key="radius"
                        :value="radius"
                    >
                        {{ radius === 0 ? 'Square (0 px)' : `${radius} px` }}
                    </option>
                </select>
            </label>
        </div>
        <div
            v-if="
                model.font?.startsWith('google:') ||
                model.heading_font?.startsWith('google:')
            "
            class="mt-4 grid gap-4 sm:grid-cols-2"
        >
            <label
                v-if="model.font?.startsWith('google:')"
                class="grid gap-2 text-sm"
                >Google Font name (body)
                <input
                    :value="model.font.slice(7)"
                    type="text"
                    maxlength="100"
                    required
                    list="google-font-family-suggestions"
                    placeholder="e.g. Roboto Slab"
                    class="min-w-0 rounded-md border bg-background p-2.5"
                    @input="setGoogleFont('font', $event)"
                />
            </label>
            <label
                v-if="model.heading_font?.startsWith('google:')"
                class="grid gap-2 text-sm"
                >Google Font name (heading)
                <input
                    :value="model.heading_font.slice(7)"
                    type="text"
                    maxlength="100"
                    required
                    list="google-font-family-suggestions"
                    placeholder="e.g. Oswald"
                    class="min-w-0 rounded-md border bg-background p-2.5"
                    @input="setGoogleFont('heading_font', $event)"
                />
            </label>
            <datalist id="google-font-family-suggestions">
                <option
                    v-for="font in googleFontOptions"
                    :key="font.label"
                    :value="font.label"
                />
            </datalist>
            <p
                class="text-xs leading-relaxed text-muted-foreground sm:col-span-2"
            >
                Enter the exact family name, not a URL or embed code. Typed
                fonts are embedded from Google and need an internet connection;
                presets remain locally hosted. The preview updates
                automatically. Save changes to use the font on your website.
            </p>
        </div>
        <GoogleFontEmbed
            :fonts="[model.font, model.heading_font]"
            show-status
        />
        <div class="mt-6 flex flex-wrap items-center gap-4">
            <label class="flex items-center gap-3 text-sm"
                >Color mode
                <select
                    v-model="mode"
                    class="rounded-md border bg-background p-2"
                >
                    <option value="light">Light mode</option>
                    <option value="dark">Dark mode</option>
                </select>
            </label>
            <span class="text-xs text-muted-foreground"
                >Light and dark colors are independent.</span
            >
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="(option, key) in colorOptions"
                :key="key"
                class="rounded-md border p-3"
            >
                <label class="flex items-center justify-between gap-3 text-sm">
                    {{ option.label }}
                    <input
                        type="color"
                        :value="colors[key] ?? option.fallback"
                        class="h-10 w-12 shrink-0 cursor-pointer rounded border bg-background p-1"
                        @input="
                            setColor(
                                key,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                </label>
                <div
                    class="mt-2 flex items-center justify-between gap-2 text-xs"
                >
                    <span class="text-muted-foreground">{{
                        colors[key] ?? 'Template default'
                    }}</span>
                    <button
                        v-if="colors[key]"
                        type="button"
                        class="underline"
                        :aria-label="`Reset ${option.label}`"
                        @click="setColor(key, null)"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>
        <p
            v-if="lowContrast"
            role="status"
            class="mt-4 rounded-md border border-amber-600 p-3 text-sm text-amber-800 dark:text-amber-300"
        >
            Low contrast: choose more distinct text and background colors so
            visitors can read them comfortably.
        </p>
        <div
            class="mt-5 border p-5"
            :style="sampleStyle"
            aria-label="Style preview"
        >
            <p class="text-xs">Style preview · {{ mode }} mode</p>
            <h2
                class="mt-3 text-2xl font-semibold"
                :style="{
                    fontFamily: fontStack(model.heading_font) || 'inherit',
                }"
            >
                Your collection
            </h2>
            <p
                class="mt-2 text-sm"
                :style="{ color: colors.muted ?? 'inherit' }"
            >
                A sample of your typography, colors and corners.
            </p>
            <div
                class="mt-4 border p-4 text-sm"
                :style="{
                    background:
                        colors.panel ??
                        (mode === 'dark' ? '#223140' : '#fdfefe'),
                    borderColor: colors.border ?? 'inherit',
                    borderRadius: `${model.radius ?? 4}px`,
                }"
            >
                Product card
            </div>
            <span
                class="mt-4 inline-block px-4 py-2 text-sm"
                :style="{
                    background: sampleAccent,
                    color: sampleAccentText,
                    borderRadius: `${model.radius ?? 4}px`,
                }"
                >View collection</span
            >
        </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-muted-foreground">
                This sample updates immediately. Save changes before opening the
                full website preview.
            </p>
            <button
                type="button"
                class="rounded-md border px-3 py-2 text-sm"
                @click="model = {}"
            >
                Reset this template
            </button>
        </div>
    </fieldset>
</template>
