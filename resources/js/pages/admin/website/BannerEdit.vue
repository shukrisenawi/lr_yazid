<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import ImageUpload from '@/components/ImageUpload.vue';
import { websiteCopy as copy } from '@/lib/websiteCopy';
import { localDateTime } from '@/types/program';
import type { Banner } from '@/types/website';
const props = defineProps<{ banner: Banner | null; imageUrl: string | null }>();
const uploadKey = ref(0);
const form = useForm({
    _method: props.banner ? 'put' : 'post',
    title: props.banner?.title ?? '',
    subtitle: props.banner?.subtitle ?? '',
    background_theme: props.banner?.background_theme ?? 'blue-white',
    gradient_start: props.banner?.gradient_start ?? '#bfdbfe',
    gradient_end: props.banner?.gradient_end ?? '#ffffff',
    image: null as File | null,
    media_type: props.banner?.media_type ?? 'image',
    youtube_url: props.banner?.youtube_url ?? '',
    youtube_autoplay: props.banner?.youtube_autoplay ?? true,
    youtube_sound: props.banner?.youtube_sound ?? true,
    image_alt: props.banner?.image_alt ?? '',
    link_label: props.banner?.link_label ?? '',
    link_path: props.banner?.link_path ?? '',
    status: props.banner?.status ?? 'draft',
    position: props.banner?.position ?? 0,
    version: props.banner?.version ?? null,
    starts_at: localDateTime(props.banner?.starts_at ?? undefined).slice(0, 16),
    ends_at: localDateTime(props.banner?.ends_at ?? undefined).slice(0, 16),
});
function upload(event: Event) {
    form.image = (event.target as HTMLInputElement).files?.[0] ?? null;
}
function save() {
    if (form.media_type === 'youtube') form.image = null;
    else form.youtube_url = '';
    form._method = props.banner ? 'put' : 'post';
    form.post(
        props.banner ? `/admin/banners/${props.banner.id}` : '/admin/banners',
        {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.version = props.banner?.version ?? null;
                form.image = null;
                uploadKey.value++;
            },
        },
    );
}
</script>
<template>
    <Head :title="banner ? copy.edit : copy.create" />
    <div class="mx-auto w-full max-w-4xl p-6 md:p-10">
        <Link href="/admin/banners" class="text-sm underline">{{
            copy.back
        }}</Link>
        <h1 class="mt-5 text-3xl font-semibold">
            {{ banner ? copy.edit : copy.create }}
        </h1>
        <p class="mt-4 text-sm leading-relaxed text-muted-foreground">
            {{ copy.bannerHelp }}
        </p>
        <form class="mt-8 space-y-6" @submit.prevent="save">
            <label class="grid gap-2 text-sm"
                ><span
                    >{{ copy.title }}
                    <span class="text-red-600" aria-hidden="true">*</span></span
                ><input
                    v-model="form.title"
                    required
                    maxlength="100"
                    class="rounded-md border bg-transparent p-2.5"
            /></label>
            <label class="grid gap-2 text-sm"
                >{{ copy.subtitle
                }}<textarea
                    v-model="form.subtitle"
                    maxlength="200"
                    rows="2"
                    class="rounded-md border bg-transparent p-3"
                />
            </label>
            <img
                v-if="imageUrl && form.media_type === 'image'"
                :src="imageUrl"
                :alt="form.image_alt"
                class="aspect-[5/4] max-h-64 max-w-full rounded-md object-cover"
            />
            <fieldset class="space-y-3">
                <legend class="text-sm font-medium">Slide background</legend>
                <label class="grid gap-2 text-sm">
                    Colour theme
                    <select
                        v-model="form.background_theme"
                        class="rounded-md border bg-background p-2.5"
                    >
                        <option value="blue-white">
                            Blue &amp; white · default
                        </option>
                        <option value="custom">Custom gradient colours</option>
                        <option value="sunshine">
                            Sunshine · yellow &amp; peach
                        </option>
                        <option value="sky">Sky · blue &amp; aqua</option>
                        <option value="mint">Mint · green &amp; lemon</option>
                        <option value="rose">Rose · pink &amp; peach</option>
                    </select>
                </label>
                <div
                    v-if="form.background_theme === 'custom'"
                    class="grid gap-4 sm:grid-cols-2"
                >
                    <label class="grid gap-2 text-sm">
                        <span
                            >Gradient start
                            <span class="text-red-600" aria-hidden="true"
                                >*</span
                            ></span
                        >
                        <input
                            v-model="form.gradient_start"
                            type="color"
                            required
                            class="h-12 w-full cursor-pointer rounded-md border bg-background p-1"
                        />
                        <span class="text-xs text-muted-foreground">{{
                            form.gradient_start
                        }}</span>
                    </label>
                    <label class="grid gap-2 text-sm">
                        <span
                            >Gradient end
                            <span class="text-red-600" aria-hidden="true"
                                >*</span
                            ></span
                        >
                        <input
                            v-model="form.gradient_end"
                            type="color"
                            required
                            class="h-12 w-full cursor-pointer rounded-md border bg-background p-1"
                        />
                        <span class="text-xs text-muted-foreground">{{
                            form.gradient_end
                        }}</span>
                    </label>
                </div>
                <div
                    class="banner-colour-field rounded-lg border px-6 py-8"
                    :data-background="form.background_theme"
                    :style="{
                        '--gradient-start': form.gradient_start,
                        '--gradient-end': form.gradient_end,
                    }"
                >
                    <p class="font-semibold">
                        {{ form.title || 'Your slide title' }}
                    </p>
                    <p class="mt-2 text-sm text-muted-foreground">
                        Background preview · full-width on your homepage
                    </p>
                </div>
            </fieldset>
            <label class="grid gap-2 text-sm">
                Jenis media banner
                <select v-model="form.media_type" class="rounded-md border bg-background p-2.5">
                    <option value="image">Muat naik gambar</option>
                    <option value="youtube">Video YouTube</option>
                </select>
            </label>
            <label v-if="form.media_type === 'youtube'" class="grid gap-2 text-sm">
                <span>Pautan video YouTube <span class="text-red-600" aria-hidden="true">*</span></span>
                <input v-model="form.youtube_url" type="url" required maxlength="500" placeholder="https://www.youtube.com/watch?v=..." class="rounded-md border bg-transparent p-2.5" />
                <span class="text-xs text-muted-foreground">Masukkan pautan YouTube, youtu.be atau Shorts.</span>
            </label>
            <fieldset v-if="form.media_type === 'youtube'" class="space-y-3 rounded-md border p-4">
                <legend class="px-1 text-sm font-medium">Tetapan video YouTube</legend>
                <label class="flex items-center gap-3 text-sm">
                    <input v-model="form.youtube_autoplay" type="checkbox" class="size-4" />
                    Autoplay (main secara automatik)
                </label>
                <label class="flex items-center gap-3 text-sm">
                    <input v-model="form.youtube_sound" type="checkbox" class="size-4" />
                    Bunyi suara (hidupkan audio)
                </label>
                <p class="text-xs text-muted-foreground">
                    Autoplay dan bunyi aktif secara lalai. Pelayar mungkin menyekat autoplay dengan suara sehingga pengunjung berinteraksi dengan halaman.
                </p>
            </fieldset>
            <label v-if="form.media_type === 'image'" class="grid gap-2 text-sm"
                ><span
                    >{{ copy.image }}
                    <span
                        v-if="form.status === 'published'"
                        class="text-red-600"
                        aria-hidden="true"
                        >*</span
                    ></span
                ><ImageUpload
                    :key="uploadKey"
                    accept="image/jpeg,image/png,image/webp"
                    @change="upload"
                /><span class="text-xs text-muted-foreground">{{
                    copy.bannerImageHelp
                }}</span></label
            >
            <label v-if="form.media_type === 'image'" class="grid gap-2 text-sm"
                ><span
                    >{{ copy.alt }}
                    <span
                        v-if="form.status === 'published'"
                        class="text-red-600"
                        aria-hidden="true"
                        >*</span
                    ></span
                ><input
                    v-model="form.image_alt"
                    :required="form.status === 'published'"
                    maxlength="200"
                    class="rounded-md border bg-transparent p-2.5"
            /></label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="grid gap-2 text-sm"
                    ><span
                        >{{ copy.label }}
                        <span
                            v-if="form.link_path"
                            class="text-red-600"
                            aria-hidden="true"
                            >*</span
                        ></span
                    ><input
                        v-model="form.link_label"
                        :required="!!form.link_path"
                        maxlength="40"
                        class="rounded-md border bg-transparent p-2.5"
                /></label>
                <label class="grid gap-2 text-sm"
                    ><span
                        >{{ copy.path }}
                        <span
                            v-if="form.link_label"
                            class="text-red-600"
                            aria-hidden="true"
                            >*</span
                        ></span
                    ><input
                        v-model="form.link_path"
                        :required="!!form.link_label"
                        maxlength="500"
                        class="rounded-md border bg-transparent p-2.5"
                /></label>
            </div>
            <p class="text-xs text-muted-foreground">{{ copy.pathHelp }}</p>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="grid gap-2 text-sm"
                    ><span
                        >{{ copy.status }}
                        <span class="text-red-600" aria-hidden="true"
                            >*</span
                        ></span
                    ><select
                        v-model="form.status"
                        class="rounded-md border bg-background p-2.5"
                    >
                        <option value="draft">{{ copy.draft }}</option>
                        <option value="published">{{ copy.published }}</option>
                    </select></label
                >
                <label class="grid gap-2 text-sm"
                    ><span
                        >{{ copy.position }}
                        <span class="text-red-600" aria-hidden="true"
                            >*</span
                        ></span
                    ><input
                        v-model="form.position"
                        type="number"
                        required
                        min="0"
                        max="10000"
                        class="rounded-md border bg-transparent p-2.5"
                /></label>
                <label class="grid gap-2 text-sm"
                    >{{ copy.starts
                    }}<input
                        v-model="form.starts_at"
                        type="datetime-local"
                        class="min-w-0 rounded-md border bg-transparent p-2.5"
                /></label>
                <label class="grid gap-2 text-sm"
                    >{{ copy.ends
                    }}<input
                        v-model="form.ends_at"
                        type="datetime-local"
                        class="min-w-0 rounded-md border bg-transparent p-2.5"
                /></label>
            </div>
            <p class="text-xs text-muted-foreground">{{ copy.scheduleHelp }}</p>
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
