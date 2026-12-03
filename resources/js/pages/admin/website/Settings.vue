<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowUpRight } from '@lucide/vue';
import { computed, ref } from 'vue';
import ImageUpload from '@/components/ImageUpload.vue';
import TemplateStyleEditor from '@/components/TemplateStyleEditor.vue';
import type { TemplateCustomizations } from '@/lib/templateCustomization';
import { websiteCopy as copy } from '@/lib/websiteCopy';
import { paymentSettingsCopy } from '@/lib/paymentSettingsCopy';
import type { Website } from '@/types/website';
const props = defineProps<{
    settings: Omit<Website, 'logo_url' | 'favicon_url'> & { version: number };
    homeTemplates: Record<string, { name: string; description: string }>;
}>();
const page = usePage();
const uploadKey = ref(0);
const form = useForm({
    _method: 'put',
    website_name: props.settings.website_name,
    home_template: props.settings.home_template ?? 'executive',
    template_customizations: JSON.parse(
        JSON.stringify(props.settings.template_customizations ?? {}),
    ) as TemplateCustomizations,
    contact_email: props.settings.contact_email ?? '',
    contact_phone: props.settings.contact_phone ?? '',
    address: props.settings.address ?? '',
    footer_information: props.settings.footer_information,
    social_links: [...(props.settings.social_links ?? [])],
    logo: null as File | null,
    favicon: null as File | null,
    remove_logo: false,
    remove_favicon: false,
    version: props.settings.version,
});
const selectedCustomization = computed({
    get: () => form.template_customizations[form.home_template] ?? {},
    set: (value) => {
        form.template_customizations = {
            ...form.template_customizations,
            [form.home_template]: value,
        };
    },
});
const customizationErrors = computed(() =>
    Object.entries(form.errors)
        .filter(([key]) => key.startsWith('template_customizations'))
        .map(([, message]) => message),
);
function upload(event: Event, field: 'logo' | 'favicon') {
    form[field] = (event.target as HTMLInputElement).files?.[0] ?? null;
}
function save() {
    form.transform((data) => ({
        ...data,
        template_customizations: JSON.stringify(data.template_customizations),
    })).post('/admin/website-settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.version = props.settings.version;
            form.logo = null;
            form.favicon = null;
            form.remove_logo = false;
            form.remove_favicon = false;
            uploadKey.value++;
        },
    });
}
</script>
<template>
    <Head :title="copy.settings" />
    <div class="mx-auto w-full max-w-6xl p-6 md:p-10">
        <h1 class="text-3xl font-semibold">{{ copy.settings }}</h1>
        <p class="mt-4 text-sm leading-relaxed text-muted-foreground">
            {{ copy.settingsHelp }}
        </p>
        <nav class="mt-4 flex flex-wrap gap-5 text-sm">
            <Link href="/admin/banners" class="underline">{{
                copy.banners
            }}</Link
            ><Link href="/admin/payment-settings" class="underline">{{
                paymentSettingsCopy.title
            }}</Link>
        </nav>
        <form class="mt-8 space-y-6" @submit.prevent="save">
            <fieldset class="rounded-xl border p-5">
                <legend class="px-2 text-lg font-semibold">
                    Homepage design
                </legend>
                <p class="mb-5 text-sm text-muted-foreground">
                    {{ Object.keys(homeTemplates).length }} formal, professional
                    storefront designs. Preview each layout with your own
                    products and banners before publishing. Your live website
                    only changes when you save.
                </p>
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="(template, key, index) in homeTemplates"
                        :key="key"
                        class="flex flex-col overflow-hidden rounded-lg border transition-colors focus-within:ring-2 focus-within:ring-primary"
                        :class="
                            form.home_template === key
                                ? 'border-primary bg-primary/5'
                                : 'hover:bg-muted'
                        "
                    >
                        <label class="block cursor-pointer">
                            <img
                                :src="`/images/home-templates/${key}.webp`"
                                :alt="`${template.name} layout preview`"
                                width="640"
                                height="390"
                                loading="lazy"
                                class="aspect-[640/390] w-full border-b bg-muted object-contain"
                            />
                            <span class="flex items-start gap-3 p-4">
                                <input
                                    v-model="form.home_template"
                                    type="radio"
                                    name="home_template"
                                    :value="key"
                                    class="mt-1 accent-primary"
                                />
                                <span>
                                    <span class="block font-semibold"
                                        >{{
                                            String(index + 1).padStart(2, '0')
                                        }}
                                        · {{ template.name }}</span
                                    >
                                    <span
                                        class="mt-1 block text-sm text-muted-foreground"
                                        >{{ template.description }}</span
                                    >
                                    <span
                                        v-if="settings.home_template === key"
                                        class="mt-2 block text-xs font-medium text-primary"
                                        >Currently live</span
                                    >
                                </span>
                            </span>
                        </label>
                        <a
                            :href="`/?home_template=${key}`"
                            target="_blank"
                            rel="noopener"
                            class="mt-auto flex items-center justify-between border-t px-4 py-3 text-xs font-medium hover:bg-muted"
                            :aria-label="`Preview this design: ${template.name}`"
                            >Preview this design
                            <ArrowUpRight :size="15" aria-hidden="true"
                        /></a>
                    </div>
                </div>
                <TemplateStyleEditor
                    :key="form.home_template"
                    v-model="selectedCustomization"
                    :template-name="
                        homeTemplates[form.home_template]?.name ??
                        form.home_template
                    "
                />
                <p
                    v-for="(message, index) in customizationErrors"
                    :key="index"
                    role="alert"
                    class="mt-3 text-sm text-red-700 dark:text-red-400"
                >
                    {{ message }}
                </p>
                <div class="mt-5 flex flex-wrap items-center gap-4">
                    <a
                        :href="`/?home_template=${form.home_template}`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-3 rounded-md border px-4 py-2 text-sm font-medium hover:bg-muted"
                        >Preview selected design
                        <ArrowUpRight :size="16" aria-hidden="true"
                    /></a>
                    <span class="text-sm text-muted-foreground"
                        >Selected:
                        {{ homeTemplates[form.home_template]?.name }}</span
                    >
                    <button
                        :disabled="form.processing || !!form.errors.version"
                        class="ml-auto rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-50"
                    >
                        {{ form.processing ? 'Saving…' : copy.save }}
                    </button>
                </div>
                <p class="mt-3 text-xs text-muted-foreground">
                    Images show sample layouts. Your published products, banners
                    and categories are kept.
                </p>
                <p
                    v-if="form.errors.home_template"
                    role="alert"
                    class="mt-3 text-sm text-red-700 dark:text-red-400"
                >
                    {{ form.errors.home_template }}
                </p>
            </fieldset>
            <label class="grid gap-2 text-sm"
                ><span
                    >{{ copy.name }}
                    <span class="text-red-600" aria-hidden="true">*</span></span
                ><input
                    v-model="form.website_name"
                    required
                    maxlength="80"
                    class="rounded-md border bg-transparent p-2.5"
            /></label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="grid gap-2 text-sm"
                    >{{ copy.email
                    }}<input
                        v-model="form.contact_email"
                        type="email"
                        maxlength="254"
                        class="rounded-md border bg-transparent p-2.5"
                /></label>
                <label class="grid gap-2 text-sm"
                    >{{ copy.phone
                    }}<input
                        v-model="form.contact_phone"
                        type="tel"
                        maxlength="40"
                        class="rounded-md border bg-transparent p-2.5"
                /></label>
            </div>
            <label class="grid gap-2 text-sm"
                >{{ copy.address
                }}<textarea
                    v-model="form.address"
                    rows="3"
                    maxlength="1000"
                    class="rounded-md border bg-transparent p-3"
                />
            </label>
            <label class="grid gap-2 text-sm"
                ><span
                    >{{ copy.footer }}
                    <span class="text-red-600" aria-hidden="true">*</span></span
                ><textarea
                    v-model="form.footer_information"
                    required
                    rows="2"
                    maxlength="300"
                    class="rounded-md border bg-transparent p-3"
                />
            </label>
            <p class="text-sm text-muted-foreground">{{ copy.imageHelp }}</p>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <img
                        v-if="page.props.website.logo_url"
                        :src="page.props.website.logo_url"
                        alt=""
                        class="mb-3 h-16 max-w-full object-contain"
                    /><label class="grid gap-2 text-sm"
                        >{{ copy.logo
                        }}<ImageUpload
                            :key="`logo-${uploadKey}`"
                            accept="image/jpeg,image/png,image/webp"
                            @change="upload($event, 'logo')" /></label
                    ><label class="mt-3 flex items-center gap-2 text-sm"
                        ><input v-model="form.remove_logo" type="checkbox" />{{
                            copy.removeLogo
                        }}</label
                    >
                </div>
                <div>
                    <img
                        v-if="page.props.website.favicon_url"
                        :src="page.props.website.favicon_url"
                        alt=""
                        class="mb-3 size-12 object-contain"
                    /><label class="grid gap-2 text-sm"
                        >{{ copy.favicon
                        }}<ImageUpload
                            :key="`favicon-${uploadKey}`"
                            accept="image/jpeg,image/png,image/webp"
                            @change="upload($event, 'favicon')" /></label
                    ><label class="mt-3 flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.remove_favicon"
                            type="checkbox"
                        />{{ copy.removeFavicon }}</label
                    >
                </div>
            </div>
            <fieldset class="space-y-4 border-y py-5">
                <legend class="text-base font-semibold">
                    {{ copy.social }}
                </legend>
                <div
                    v-for="(link, index) in form.social_links"
                    :key="index"
                    class="grid gap-3 sm:grid-cols-[1fr_2fr_auto] sm:items-end"
                >
                    <label class="grid gap-2 text-sm"
                        ><span
                            >{{ copy.label }}
                            <span class="text-red-600" aria-hidden="true"
                                >*</span
                            ></span
                        ><input
                            v-model="link.label"
                            required
                            maxlength="40"
                            class="min-w-0 rounded-md border bg-transparent p-2.5"
                    /></label>
                    <label class="grid gap-2 text-sm"
                        ><span
                            >{{ copy.url }}
                            <span class="text-red-600" aria-hidden="true"
                                >*</span
                            ></span
                        ><input
                            v-model="link.url"
                            required
                            type="url"
                            maxlength="500"
                            class="min-w-0 rounded-md border bg-transparent p-2.5"
                    /></label>
                    <button
                        type="button"
                        class="rounded-md border px-3 py-2.5 text-sm"
                        @click="form.social_links.splice(index, 1)"
                    >
                        {{ copy.remove }}
                    </button>
                </div>
                <button
                    type="button"
                    :disabled="form.social_links.length >= 6"
                    class="rounded-md border px-4 py-2 text-sm disabled:opacity-50"
                    @click="form.social_links.push({ label: '', url: '' })"
                >
                    {{ copy.addSocial }}
                </button>
            </fieldset>
            <p
                v-if="Object.keys(form.errors).length"
                role="alert"
                class="text-sm text-red-700 dark:text-red-400"
            >
                {{ Object.values(form.errors).join(' ') }}
            </p>
            <button
                :disabled="form.processing || !!form.errors.version"
                class="rounded-md bg-emerald-800 px-5 py-3 text-sm text-white hover:bg-emerald-900 disabled:opacity-50"
            >
                {{ copy.save }}
            </button>
        </form>
    </div>
</template>
