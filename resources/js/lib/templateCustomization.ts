import { homeDesigns } from './homeDesigns';

export const systemFontOptions = {
    default: { label: 'Template default', stack: '' },
    instrument: {
        label: 'Instrument Sans',
        stack: '"Instrument Sans", sans-serif',
    },
    arial: { label: 'Arial', stack: 'Arial, Helvetica, sans-serif' },
    verdana: { label: 'Verdana', stack: 'Verdana, Geneva, sans-serif' },
    trebuchet: {
        label: 'Trebuchet MS',
        stack: '"Trebuchet MS", Arial, sans-serif',
    },
    georgia: { label: 'Georgia', stack: 'Georgia, "Times New Roman", serif' },
    times: {
        label: 'Times New Roman',
        stack: '"Times New Roman", Times, serif',
    },
    mono: { label: 'Courier New', stack: '"Courier New", Courier, monospace' },
} as const;

export const googleFontOptions = {
    poppins: { label: 'Poppins', stack: '"Poppins", sans-serif' },
    roboto: { label: 'Roboto', stack: '"Roboto", sans-serif' },
    open_sans: { label: 'Open Sans', stack: '"Open Sans", sans-serif' },
    montserrat: { label: 'Montserrat', stack: '"Montserrat", sans-serif' },
    nunito: { label: 'Nunito', stack: '"Nunito", sans-serif' },
    dm_sans: { label: 'DM Sans', stack: '"DM Sans", sans-serif' },
    raleway: { label: 'Raleway', stack: '"Raleway", sans-serif' },
    lato: { label: 'Lato', stack: '"Lato", sans-serif' },
    playfair_display: {
        label: 'Playfair Display',
        stack: '"Playfair Display", Georgia, serif',
    },
    lora: { label: 'Lora', stack: '"Lora", Georgia, serif' },
} as const;
export const fontOptions = { ...systemFontOptions, ...googleFontOptions };

export const colorOptions = {
    background: {
        label: 'Page background',
        variable: '--home-bg',
        fallback: '#f6f8fb',
    },
    text: { label: 'Main text', variable: '--home-ink', fallback: '#1b3048' },
    muted: {
        label: 'Secondary text',
        variable: '--home-muted',
        fallback: '#596a7d',
    },
    accent: {
        label: 'Buttons and accent',
        variable: '--home-accent',
        fallback: '#193e68',
    },
    accent_text: {
        label: 'Button text',
        variable: '--home-accent-ink',
        fallback: '#f8faff',
    },
    panel: {
        label: 'Cards and header',
        variable: '--home-panel',
        fallback: '#fdfefe',
    },
    border: { label: 'Borders', variable: '--home-line', fallback: '#d6dee8' },
} as const;
export type FontKey = keyof typeof fontOptions | `google:${string}`;

/** Family names, never URLs, CSS declarations or axis/query syntax. */
export function googleFontFamily(font: unknown): string | null {
    if (typeof font !== 'string' || !font.startsWith('google:')) return null;
    const name = font.slice(7).trim().replace(/ +/g, ' ');
    return /^[\p{L}\p{N}][\p{L}\p{N} -]{0,99}$/u.test(name) ? name : null;
}

export function fontStack(font: unknown): string {
    const family = googleFontFamily(font);
    if (family) return `"${family}", sans-serif`;
    return typeof font === 'string' && Object.hasOwn(fontOptions, font)
        ? fontOptions[font as keyof typeof fontOptions].stack
        : '';
}

export function googleFontUrl(family: string): string {
    const query = new URLSearchParams({ family, display: 'swap' });
    return `https://fonts.googleapis.com/css2?${query}`;
}
export type ColorKey = keyof typeof colorOptions;
export type ThemeColors = Partial<Record<ColorKey, string | null>>;
export type TemplateCustomization = {
    font?: FontKey | null;
    heading_font?: FontKey | null;
    radius?: number | null;
    light?: ThemeColors;
    dark?: ThemeColors;
};
export type TemplateCustomizations = Record<string, TemplateCustomization>;

/** Only known tokens are emitted. Never accept arbitrary CSS, selectors or URLs. */
export function customizationCss(
    template: string | undefined,
    value?: TemplateCustomization,
): string {
    if (!template || !Object.hasOwn(homeDesigns, template) || !value) return '';
    const root = `.storefront[data-home-template="${template}"]`;
    const targets = `${root}, ${root} .home-design`;
    const declarations: string[] = [];
    for (const [key, property] of [
        ['font', '--custom-body-font'],
        ['heading_font', '--home-heading-font'],
    ] as const) {
        const stack = fontStack(value[key]);
        if (stack) declarations.push(`${property}:${stack}!important`);
    }
    if (
        typeof value.radius === 'number' &&
        Number.isInteger(value.radius) &&
        value.radius >= 0 &&
        value.radius <= 32
    )
        declarations.push(`--home-radius:${value.radius}px!important`);
    let css = declarations.length
        ? `${targets}{${declarations.join(';')}}`
        : '';
    for (const mode of ['light', 'dark'] as const) {
        const colors = value[mode];
        if (!colors) continue;
        const prefix = mode === 'dark' ? '.dark ' : ':root:not(.dark) ';
        const rules = Object.entries(colorOptions).flatMap(([key, option]) => {
            const color = colors[key as ColorKey];
            return typeof color === 'string' && /^#[0-9a-f]{6}$/i.test(color)
                ? [`${option.variable}:${color}!important`]
                : [];
        });
        if (rules.length)
            css += `${prefix}${root},${prefix}${root} .home-design{${rules.join(';')}}`;
        // Some compositions deliberately use a campaign colour or gradient.
        // Override these only when that particular colour is customized.
        const valid = (key: ColorKey) =>
            typeof colors[key] === 'string' &&
            /^#[0-9a-f]{6}$/i.test(colors[key]!);
        if (valid('background'))
            css += `${prefix}${root} .design-hero{background:var(--home-bg)!important;color:var(--home-ink)!important}${prefix}${root} :is(.design-eyebrow,.design-hero-copy>p){color:var(--home-muted)!important}`;
        if (valid('text'))
            css += `${prefix}${root} .design-hero{color:var(--home-ink)!important}`;
        if (valid('muted'))
            css += `${prefix}${root} :is(.design-eyebrow,.design-hero-copy>p){color:var(--home-muted)!important}`;
        if (valid('accent'))
            css += `${prefix}${root} .design-cta{background:var(--home-accent)!important;border-color:var(--home-accent)!important}`;
        if (valid('accent_text'))
            css += `${prefix}${root} .design-cta{color:var(--home-accent-ink)!important}`;
    }
    return css;
}
