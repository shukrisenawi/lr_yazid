export type Website = {
    template_customizations?: import('@/lib/templateCustomization').TemplateCustomizations;
    home_template: string;
    website_name: string;
    logo_url: string | null;
    favicon_url: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    address: string | null;
    footer_information: string;
    social_links: { label: string; url: string }[];
};
export type Banner = {
    media_type?: 'image' | 'youtube';
    youtube_url?: string | null;
    youtube_autoplay?: boolean;
    youtube_sound?: boolean;
    background_theme?:
        | 'blue-white'
        | 'custom'
        | 'sunshine'
        | 'sky'
        | 'mint'
        | 'rose';
    gradient_start?: string | null;
    gradient_end?: string | null;
    id: number;
    title: string;
    subtitle: string | null;
    image_alt: string | null;
    link_label: string | null;
    link_path: string | null;
    status: 'draft' | 'published';
    position: number;
    version: number;
    starts_at: string | null;
    ends_at: string | null;
};
export type PublicBanner = Pick<
    Banner,
    | 'id'
    | 'title'
    | 'subtitle'
    | 'image_alt'
    | 'link_label'
    | 'link_path'
    | 'background_theme'
    | 'gradient_start'
    | 'gradient_end'
> & { media_type?: 'image' | 'youtube'; youtube_embed_url?: string | null; image_url: string | null };
