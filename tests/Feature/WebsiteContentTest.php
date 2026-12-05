<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\HomepageBanner;
use App\Models\Product;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\StorefrontPreview;
use App\Services\WebsiteContentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebsiteContentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->create();
        $this->admin->role = UserRole::Admin;
        $this->admin->save();
    }

    private function settings(array $changes = []): array
    {
        return [...['website_name' => 'QA Store', 'contact_email' => 'hello@example.com', 'contact_phone' => '+60 (12) 345-6789',
            'address' => 'QA business address', 'footer_information' => 'Actual business information.',
            'social_links' => [['label' => 'Community', 'url' => 'https://example.com/community']],
            'remove_logo' => false, 'remove_favicon' => false, 'version' => 1], ...$changes];
    }

    private function banner(array $changes = []): array
    {
        return [...['title' => 'Seasonal collection', 'subtitle' => 'Explore the new arrivals.',
            'image_alt' => 'Products on a shelf', 'link_label' => 'Browse products', 'link_path' => '/products',
            'status' => 'draft', 'position' => 0, 'starts_at' => null, 'ends_at' => null], ...$changes];
    }

    private function createBanner(array $changes = []): HomepageBanner
    {
        $this->actingAs($this->admin)->post('/admin/banners', $this->banner($changes))->assertSessionHasNoErrors();

        return HomepageBanner::latest('id')->firstOrFail();
    }

    public function test_youtube_banner_can_be_published_without_an_image(): void
    {
        $banner = $this->createBanner(['media_type' => 'youtube', 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'status' => 'published', 'image_alt' => null]);
        $this->assertSame('youtube', $banner->media_type);
        $this->get('/')->assertInertia(fn (Assert $view) => $view
            ->where('banners.0.media_type', 'youtube')
            ->where('banners.0.image_url', null)
            ->where('banners.0.youtube_embed_url', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&mute=0&playsinline=1'));
        $this->put("/admin/banners/$banner->id", $this->banner(['media_type' => 'image', 'status' => 'published', 'version' => 1]))
            ->assertSessionHasErrors('image');
    }

    public function test_youtube_playback_options_default_on_and_can_be_changed_independently(): void
    {
        $banner = $this->createBanner(['media_type' => 'youtube', 'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ', 'status' => 'published']);
        $this->assertTrue($banner->youtube_autoplay);
        $this->assertTrue($banner->youtube_sound);
        foreach ([[false, false], [false, true], [true, false], [true, true]] as [$autoplay, $sound]) {
            $this->put("/admin/banners/$banner->id", $this->banner([
                'media_type' => 'youtube', 'youtube_url' => $banner->youtube_url, 'status' => 'published',
                'youtube_autoplay' => $autoplay, 'youtube_sound' => $sound, 'version' => $banner->fresh()->version,
            ]))->assertSessionHasNoErrors();
            $this->assertSame($autoplay, $banner->fresh()->youtube_autoplay);
            $this->assertSame($sound, $banner->fresh()->youtube_sound);
            $this->get('/')->assertInertia(fn (Assert $view) => $view->where('banners.0.youtube_embed_url',
                'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay='.(int) $autoplay.'&mute='.(int) (! $sound).'&playsinline=1'));
        }
        $this->put("/admin/banners/$banner->id", $this->banner([
            'youtube_autoplay' => 'invalid', 'youtube_sound' => 'invalid', 'version' => $banner->fresh()->version,
        ]))->assertSessionHasErrors(['youtube_autoplay', 'youtube_sound']);
    }

    public function test_youtube_banner_rejects_missing_and_untrusted_urls(): void
    {
        foreach ([null, 'https://evil.example/watch?v=dQw4w9WgXc', 'https://youtube.com.evil.example/watch?v=dQw4w9WgXc',
            'https://youtube.com/watch?v=invalid', 'javascript:alert(1)'] as $url) {
            $this->actingAs($this->admin)->post('/admin/banners', $this->banner(['media_type' => 'youtube', 'youtube_url' => $url]))
                ->assertSessionHasErrors('youtube_url');
        }
    }

    public function test_banner_background_can_be_saved_updated_and_published(): void
    {
        $banner = $this->createBanner(['background_theme' => 'mint',
            'status' => 'published', 'image' => UploadedFile::fake()->image('banner.jpg', 1000, 800)]);
        $this->assertSame('mint', $banner->background_theme);
        $this->get('/')->assertInertia(fn (Assert $view) => $view->where('banners.0.background_theme', 'mint'));
        $this->put("/admin/banners/$banner->id", $this->banner([
            'version' => 1, 'background_theme' => 'rose',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('rose', $banner->fresh()->background_theme);
    }

    public function test_banner_background_defaults_and_rejects_unknown_themes(): void
    {
        $banner = $this->createBanner();
        $this->assertSame('blue-white', $banner->background_theme);
        $this->post('/admin/banners', $this->banner(['background_theme' => 'url(evil)']))
            ->assertSessionHasErrors('background_theme');
    }

    public function test_custom_gradient_colours_are_validated_saved_and_exposed(): void
    {
        $banner = $this->createBanner(['background_theme' => 'custom',
            'gradient_start' => '#aabbff', 'gradient_end' => '#ffffff',
            'status' => 'published', 'image' => UploadedFile::fake()->image('gradient.jpg', 1000, 800)]);
        $this->assertSame('#aabbff', $banner->gradient_start);
        $this->get('/')->assertInertia(fn (Assert $view) => $view
            ->where('banners.0.background_theme', 'custom')
            ->where('banners.0.gradient_start', '#aabbff')
            ->where('banners.0.gradient_end', '#ffffff'));
        $this->post('/admin/banners', $this->banner(['background_theme' => 'custom',
            'gradient_start' => 'url(evil)', 'gradient_end' => '#123']))
            ->assertSessionHasErrors(['gradient_start', 'gradient_end']);
        $this->post('/admin/banners', $this->banner(['background_theme' => 'custom']))
            ->assertSessionHasErrors(['gradient_start', 'gradient_end']);
    }

    public function test_general_settings_have_safe_defaults_before_any_admin_visit(): void
    {
        $this->get('/')->assertSee('data-inertia="website-icon"', false)->assertInertia(fn (Assert $view) => $view
            ->where('website.website_name', 'Csiti.my')->where('website.logo_url', null)
            ->where('website.favicon_url', null)->has('website.social_links', 0)->has('banners', 0));
        $this->assertDatabaseCount('website_settings', 0);
        $this->actingAs($this->admin)->get('/admin/website-settings')->assertInertia(fn (Assert $view) => $view
            ->where('settings.version', 1)->where('settings.website_name', 'Csiti.my'));
    }

    public function test_settings_singleton_keeps_its_fixed_key_after_reinitialization(): void
    {
        WebsiteSetting::current()->delete();
        $this->assertSame(1, WebsiteSetting::current()->id);
        $this->assertDatabaseCount('website_settings', 1);
    }

    public function test_all_thirteen_home_templates_can_be_saved_and_published(): void
    {
        $templates = config('home_templates');
        $this->assertCount(13, $templates);
        $this->assertSame('en', config('app.locale'));
        $this->assertSame('en', config('app.fallback_locale'));
        $this->assertSame('Executive', $templates['executive']['name']);
        $this->assertSame('Corporate', $templates['corporate']['name']);
        $this->assertSame('Brand Standard', $templates['brand']['name']);
        $this->assertSame('Heritage', $templates['heritage']['name']);
        $this->assertSame('Original', $templates['original']['name']);
        $this->get('/')->assertInertia(fn (Assert $view) => $view
            ->where('website.home_template', 'executive')->where('previewTemplate', null));
        $this->actingAs($this->admin)->get('/admin/website-settings')
            ->assertInertia(fn (Assert $view) => $view->has('homeTemplates', 13));
        foreach (array_keys($templates) as $template) {
            $version = WebsiteSetting::current()->version;
            $this->put('/admin/website-settings', $this->settings([
                'home_template' => $template, 'version' => $version,
                'template_customizations' => [$template => ['font' => 'arial', 'radius' => 8, 'light' => ['accent' => '#123456']]],
            ]))->assertSessionHasNoErrors();
            $this->assertSame($template, WebsiteSetting::current()->home_template);
            $this->get('/')->assertInertia(fn (Assert $view) => $view->where('website.home_template', $template));
            $this->assertSame('arial', WebsiteSetting::current()->template_customizations[$template]['font']);
        }
    }

    public function test_template_styles_are_independent_and_shared_across_shopping_pages(): void
    {
        $styles = [
            'executive' => ['font' => 'arial', 'heading_font' => 'georgia', 'radius' => 24,
                'light' => ['background' => '#f0f4ff', 'text' => '#123456', 'accent' => '#234567'],
                'dark' => ['background' => '#142334', 'text' => '#eef4ff']],
            'original' => ['font' => 'verdana', 'radius' => 0, 'light' => ['border' => '#123456']],
        ];
        $this->actingAs($this->admin)->post('/admin/website-settings', $this->settings([
            '_method' => 'put', 'template_customizations' => json_encode($styles),
        ]))->assertSessionHasNoErrors();
        $this->assertSame($styles, WebsiteSetting::current()->template_customizations);
        $this->get('/products')->assertInertia(fn (Assert $view) => $view
            ->where('website.template_customizations', $styles));
        $this->get('/?home_template=original')->assertInertia(fn (Assert $view) => $view
            ->where('previewTemplate', 'original')->where('website.template_customizations', $styles));

        // Existing clients can omit styles without losing previous customizations.
        $this->put('/admin/website-settings', $this->settings(['version' => 2, 'home_template' => 'corporate']))
            ->assertSessionHasNoErrors();
        $this->assertSame($styles, WebsiteSetting::current()->template_customizations);
        $this->put('/admin/website-settings', $this->settings(['version' => 3, 'template_customizations' => '{}']))
            ->assertSessionHasNoErrors();
        $this->assertSame([], WebsiteSetting::current()->template_customizations);
    }

    public function test_template_customization_rejects_css_injection_unknown_keys_and_invalid_values(): void
    {
        $this->actingAs($this->admin);
        foreach ([
            ['unknown' => ['radius' => 12]],
            ['executive' => ['font' => 'url(https://example.com/font)']],
            ['executive' => ['font' => 'google:']],
            ['executive' => ['font' => 'google:Roboto&family=Bad']],
            ['executive' => ['heading_font' => 'google:</style><script>evil</script>']],
            ['executive' => ['font' => 'google:'.str_repeat('A', 101)]],
            ['executive' => ['radius' => 99]],
            ['executive' => ['radius' => -1]],
            ['executive' => ['light' => ['text' => '#ffffff;display:none']]],
            ['executive' => ['dark' => ['background' => 'url(evil)']]],
            ['executive' => ['light' => ['custom_css' => '#123456']]],
            ['executive' => ['stylesheet' => 'body{display:none}']],
            'invalid JSON',
        ] as $styles) {
            $response = $this->put('/admin/website-settings', $this->settings(['template_customizations' => $styles]));
            $response->assertSessionHasErrors();
        }
        $this->assertNull(WebsiteSetting::current()->template_customizations);
        $this->assertSame(1, WebsiteSetting::current()->version);
    }

    public function test_all_google_fonts_can_be_saved_for_body_and_headings(): void
    {
        $this->actingAs($this->admin);
        foreach (['poppins', 'roboto', 'open_sans', 'montserrat', 'nunito', 'dm_sans', 'raleway', 'lato', 'playfair_display', 'lora'] as $font) {
            $this->put('/admin/website-settings', $this->settings([
                'version' => WebsiteSetting::current()->version,
                'template_customizations' => ['executive' => ['font' => $font, 'heading_font' => $font]],
            ]))->assertSessionHasNoErrors();
            $this->get('/products')->assertInertia(fn (Assert $view) => $view
                ->where('website.template_customizations.executive.font', $font)
                ->where('website.template_customizations.executive.heading_font', $font));
        }
    }

    public function test_typed_google_fonts_are_saved_and_shared_without_affecting_other_template_styles(): void
    {
        $styles = [
            'executive' => ['font' => 'google:Roboto Slab', 'heading_font' => 'google:Oswald', 'radius' => 16],
            'original' => ['font' => 'poppins', 'light' => ['accent' => '#123456']],
        ];
        $this->actingAs($this->admin)->post('/admin/website-settings', $this->settings([
            '_method' => 'put', 'template_customizations' => json_encode($styles),
        ]))->assertSessionHasNoErrors();
        $this->assertSame($styles, WebsiteSetting::current()->template_customizations);
        $this->get('/products')->assertInertia(fn (Assert $view) => $view->where('website.template_customizations', $styles));
        $this->get('/?home_template=original')->assertInertia(fn (Assert $view) => $view
            ->where('previewTemplate', 'original')->where('website.template_customizations', $styles));
    }

    public function test_home_template_preview_is_admin_only_and_does_not_publish(): void
    {
        $this->get('/?home_template=publication')->assertInertia(fn (Assert $view) => $view
            ->where('previewTemplate', null)->where('website.home_template', 'executive'));
        $this->actingAs(User::factory()->create())->get('/?home_template=publication')
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->actingAs($this->admin)->get('/?home_template=publication')
            ->assertInertia(fn (Assert $view) => $view
                ->where('previewTemplate', 'publication')->where('website.home_template', 'executive'));
        $this->get('/?home_template[]=publication')->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->put('/admin/website-settings', $this->settings(['home_template' => 'unknown']))
            ->assertSessionHasErrors('home_template');
        $this->put('/admin/website-settings', $this->settings(['home_template' => null]))
            ->assertSessionHasErrors('home_template');
    }

    public function test_published_design_is_shared_across_the_entire_shopping_flow(): void
    {
        $customer = User::factory()->create();
        $product = Product::create(['name' => 'Theme test product', 'slug' => 'theme-test-product',
            'sku' => 'THEME-TEST', 'price_sen' => 1000, 'stock' => 10, 'status' => 'active']);
        $this->actingAs($customer)->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertSessionHasNoErrors();
        $settings = WebsiteSetting::current();
        foreach (array_keys(config('home_templates')) as $template) {
            $settings->update(['home_template' => $template,
                'template_customizations' => [$template => ['radius' => 24, 'font' => 'georgia']]]);
            foreach (['/' => 'public/Home', '/products' => 'public/Products',
                '/products/theme-test-product' => 'public/Product', '/cart' => 'public/Cart'] as $url => $component) {
                $this->get($url)->assertInertia(fn (Assert $view) => $view
                    ->component($component)->where('website.home_template', $template)
                    ->where('website.template_customizations.'.$template.'.radius', 24));
            }
        }
    }

    public function test_preview_survives_product_navigation_filters_and_reload_for_all_templates(): void
    {
        $settings = WebsiteSetting::current();
        Product::create(['name' => 'Preview product', 'slug' => 'preview-product',
            'sku' => 'PREVIEW', 'price_sen' => 1000, 'stock' => 10, 'status' => 'active']);
        $this->actingAs($this->admin);
        foreach (array_keys(config('home_templates')) as $template) {
            $this->get('/?home_template='.$template)->assertSessionHas(StorefrontPreview::SESSION_KEY, $template);
            foreach (['/products', '/products?search=Preview&sort=price_asc', '/products/preview-product', '/'] as $url) {
                $this->get($url)->assertInertia(fn (Assert $view) => $view
                    ->where('previewTemplate', $template)->where('website.home_template', 'executive'));
            }
        }
        $this->assertSame('executive', $settings->fresh()->home_template);
        $this->assertSame(1, $settings->fresh()->version);
        $this->assertDatabaseCount('website_changes', 0);
    }

    public function test_exit_preview_restores_the_live_design_on_following_pages(): void
    {
        $this->actingAs($this->admin)->get('/?home_template=corporate');
        $this->get('/?home_template=live')->assertSessionMissing(StorefrontPreview::SESSION_KEY)
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->get('/products')->assertInertia(fn (Assert $view) => $view
            ->where('previewTemplate', null)->where('website.home_template', 'executive'));
    }

    public function test_preview_does_not_leak_to_customers_or_unverified_admins(): void
    {
        $this->actingAs($this->admin)->get('/?home_template=corporate');
        $this->actingAs(User::factory()->create())->get('/products?home_template=publication')
            ->assertSessionMissing(StorefrontPreview::SESSION_KEY)
            ->assertInertia(fn (Assert $view) => $view
                ->where('previewTemplate', null)->where('website.home_template', 'executive'));
        $this->withSession([StorefrontPreview::SESSION_KEY => 'brand'])->get('/cart')
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->admin->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->admin)->get('/?home_template=publication')
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
    }

    public function test_saving_settings_exits_preview_and_publishes_the_selected_design(): void
    {
        $this->actingAs($this->admin)->get('/?home_template=publication');
        $this->put('/admin/website-settings', $this->settings(['home_template' => 'corporate']))
            ->assertSessionHasNoErrors()->assertSessionMissing(StorefrontPreview::SESSION_KEY);
        $this->get('/products')->assertInertia(fn (Assert $view) => $view
            ->where('previewTemplate', null)->where('website.home_template', 'corporate'));
    }

    public function test_invalid_preview_queries_clear_the_preview_without_publishing(): void
    {
        $this->actingAs($this->admin)->get('/?home_template=corporate');
        $this->get('/products?home_template[]=publication')->assertSessionMissing(StorefrontPreview::SESSION_KEY)
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->withSession([StorefrontPreview::SESSION_KEY => 'unknown'])->get('/products')
            ->assertInertia(fn (Assert $view) => $view->where('previewTemplate', null));
        $this->assertDatabaseCount('website_changes', 0);
    }

    public function test_stale_template_changes_are_rejected_and_omission_preserves_selection(): void
    {
        $this->actingAs($this->admin)->put('/admin/website-settings', $this->settings(['home_template' => 'corporate']))
            ->assertSessionHasNoErrors();
        $this->put('/admin/website-settings', $this->settings(['home_template' => 'commerce']))
            ->assertSessionHasErrors('version');
        $this->put('/admin/website-settings', $this->settings(['version' => 2]))
            ->assertSessionHasNoErrors();
        $this->assertSame('corporate', WebsiteSetting::current()->home_template);
    }

    public function test_brand_migration_updates_the_old_name_but_preserves_custom_names(): void
    {
        $settings = WebsiteSetting::current();
        $settings->update(['website_name' => 'Yazid Collective']);

        /** @var Migration $migration */
        $migration = require database_path('migrations/2026_11_15_000023_update_default_website_name.php');
        $migration->up();

        $this->assertSame('Csiti.my', $settings->fresh()->website_name);
        $this->assertSame(2, $settings->fresh()->version);

        $settings->update(['website_name' => 'Custom Store']);
        $migration->up();

        $this->assertSame('Custom Store', $settings->fresh()->website_name);
        $this->assertSame(2, $settings->fresh()->version);
    }

    public function test_replacement_migration_retires_old_designs_without_changing_branding(): void
    {
        $settings = WebsiteSetting::current();
        $settings->update(['home_template' => 'go_runway', 'website_name' => 'Custom Store']);
        $migration = require database_path('migrations/2026_12_03_000001_replace_legacy_home_templates.php');
        $migration->up();
        $this->assertSame('executive', $settings->fresh()->home_template);
        $this->assertSame('Custom Store', $settings->fresh()->website_name);
        $this->assertSame(2, $settings->fresh()->version);

        $settings->update(['home_template' => 'heritage']);
        $migration->up();
        $this->assertSame('heritage', $settings->fresh()->home_template);
        $this->assertSame(2, $settings->fresh()->version);
    }

    public function test_retired_templates_cannot_be_published_or_previewed(): void
    {
        $this->actingAs($this->admin);
        foreach (['classic', 'minimal', 'editorial', 'spotlight', 'catalog', 'boutique',
            'showcase', 'discovery', 'magazine', 'compact', 'go_signature', 'go_runway'] as $template) {
            $this->put('/admin/website-settings', $this->settings(['home_template' => $template]))
                ->assertSessionHasErrors('home_template');
            $this->get('/?home_template='.$template)->assertInertia(fn (Assert $view) => $view
                ->where('previewTemplate', null)->where('website.home_template', 'executive'));
        }
    }

    public function test_only_verified_admins_can_manage_website_settings_and_banners(): void
    {
        $this->get('/admin/website-settings')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->put('/admin/website-settings', $this->settings())->assertForbidden();
        $this->post('/admin/banners', $this->banner())->assertForbidden();
        $this->get('/admin/banners/create')->assertForbidden();
        $banner = $this->createBanner();
        $this->actingAs(User::factory()->create())->put("/admin/banners/$banner->id", $this->banner(['version' => 1]))->assertForbidden();
        $this->get("/admin/banners/$banner->id/edit")->assertForbidden();
        $this->admin->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->admin)->get('/admin/website-settings')->assertRedirect('/email/verify');
    }

    public function test_settings_publish_only_public_fields_and_do_not_override_payment_or_invoice_configuration(): void
    {
        $this->actingAs($this->admin)->put('/admin/website-settings', $this->settings([
            'currency' => 'USD', 'toyyibpay_secret' => 'never-save-this', 'seller_name' => 'Not an invoice issuer',
        ]))->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $view) => $view
            ->where('website.website_name', 'QA Store')->where('website.contact_email', 'hello@example.com')
            ->where('website.social_links.0.url', 'https://example.com/community')
            ->missing('website.version')->missing('website.logo_path')->missing('website.toyyibpay_secret'));
        $this->assertDatabaseCount('invoice_settings', 0);
        $this->assertSame('MYR', config('commerce.currency', 'MYR'));
        $this->assertDatabaseHas('website_changes', ['entity_type' => 'settings', 'entity_id' => 1, 'version' => 2, 'admin_id' => $this->admin->id]);
    }

    public function test_logo_and_favicon_are_reencoded_and_can_be_removed_without_destroying_audit_assets(): void
    {
        $this->actingAs($this->admin)->post('/admin/website-settings', $this->settings([
            '_method' => 'put', 'logo' => UploadedFile::fake()->image('logo.png', 200, 100),
            'favicon' => UploadedFile::fake()->image('icon.png', 64, 64),
        ]))->assertSessionHasNoErrors();
        $settings = WebsiteSetting::current();
        Storage::disk('public')->assertExists([$settings->logo_path, $settings->favicon_path]);
        $this->assertStringEndsWith('.webp', $settings->logo_path);
        $this->assertSame('image/webp', Storage::disk('public')->mimeType($settings->favicon_path));
        $this->get('/')->assertInertia(fn (Assert $view) => $view->where('website.logo_url', Storage::disk('public')->url($settings->logo_path)));
        $this->put('/admin/website-settings', $this->settings(['version' => 2, 'remove_logo' => true, 'remove_favicon' => true]))->assertSessionHasNoErrors();
        $this->assertNull($settings->fresh()->logo_path);
        $this->assertNull($settings->fresh()->favicon_path);
        Storage::disk('public')->assertExists([$settings->logo_path, $settings->favicon_path]);
        $this->assertDatabaseCount('website_changes', 2);
    }

    public function test_unsafe_social_links_oversized_fields_and_svg_uploads_are_rejected(): void
    {
        $this->actingAs($this->admin);
        foreach (['javascript:alert(1)', '//evil.test', 'http://example.com', 'https://user:pass@example.com', 'https://example.com/\\evil', 'https://example.com/a b'] as $url) {
            $this->put('/admin/website-settings', $this->settings(['social_links' => [['label' => 'Invalid', 'url' => $url]]]))
                ->assertSessionHasErrors('social_links.0.url');
        }
        $this->post('/admin/website-settings', $this->settings(['_method' => 'put',
            'logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            'favicon' => UploadedFile::fake()->image('icon.png', 64, 32), 'website_name' => str_repeat('a', 81),
            'contact_phone' => 'javascript:evil',
        ]))->assertSessionHasErrors(['logo', 'favicon', 'website_name', 'contact_phone']);
        $this->assertDatabaseCount('website_changes', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_stale_settings_updates_are_rejected_and_identical_saves_are_idempotent(): void
    {
        $this->actingAs($this->admin)->put('/admin/website-settings', $this->settings())->assertSessionHasNoErrors();
        $this->put('/admin/website-settings', $this->settings(['version' => 2]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('website_changes', 1);
        $this->put('/admin/website-settings', $this->settings(['website_name' => 'Stale name']))->assertSessionHasErrors('version');
        $this->assertSame('QA Store', WebsiteSetting::current()->website_name);
        $this->assertSame(2, WebsiteSetting::current()->version);
    }

    public function test_multipart_settings_can_save_without_any_social_links(): void
    {
        $data = $this->settings(['_method' => 'put']);
        unset($data['social_links']);
        $this->actingAs($this->admin)->post('/admin/website-settings', $data)->assertSessionHasNoErrors();
        $this->assertSame([], WebsiteSetting::current()->social_links);
    }

    public function test_failed_database_write_removes_only_newly_uploaded_assets(): void
    {
        WebsiteSetting::current();
        Storage::disk('public')->put('website/existing.webp', 'existing asset');
        Event::listen('eloquent.saving: '.WebsiteSetting::class, function (WebsiteSetting $settings): void {
            if ($settings->website_name === 'Force rollback') {
                throw new \RuntimeException('Injected storage rollback test.');
            }
        });
        try {
            app(WebsiteContentService::class)->settings($this->admin, $this->settings([
                'website_name' => 'Force rollback', 'logo' => UploadedFile::fake()->image('new.png'),
            ]));
            $this->fail('Expected the injected database failure.');
        } catch (\RuntimeException $error) {
            $this->assertSame('Injected storage rollback test.', $error->getMessage());
        }
        $this->assertSame(['website/existing.webp'], Storage::disk('public')->allFiles());
        $this->assertSame(1, WebsiteSetting::current()->version);
        $this->assertDatabaseCount('website_changes', 0);
    }

    public function test_banner_publication_requires_an_image_and_alt_text_and_drafts_do_not_leak(): void
    {
        $banner = $this->createBanner();
        $this->get('/')->assertInertia(fn (Assert $view) => $view->has('banners', 0));
        $this->put("/admin/banners/$banner->id", $this->banner(['version' => 1, 'status' => 'published']))->assertSessionHasErrors('image');
        $this->put("/admin/banners/$banner->id", $this->banner(['version' => 1, 'status' => 'published', 'image_alt' => null]))->assertSessionHasErrors('image_alt');
        $this->assertSame('draft', $banner->fresh()->status);
    }

    public function test_published_banner_displays_safe_public_fields_and_can_be_unpublished(): void
    {
        $banner = $this->createBanner(['status' => 'published', 'image' => UploadedFile::fake()->image('banner.jpg', 1000, 800)]);
        $this->get('/')->assertInertia(fn (Assert $view) => $view
            ->has('banners', 1)->where('banners.0.title', 'Seasonal collection')
            ->where('banners.0.image_url', Storage::disk('public')->url($banner->image_path))
            ->missing('banners.0.image_path')->missing('banners.0.version')->missing('banners.0.status'));
        $this->put("/admin/banners/$banner->id", $this->banner(['version' => 1]))->assertSessionHasNoErrors();
        $this->get('/')->assertInertia(fn (Assert $view) => $view->has('banners', 0));
        $this->assertDatabaseCount('website_changes', 2);
        $this->assertSame('published', json_decode(DB::table('website_changes')->where('entity_type', 'banner')->where('version', 1)->value('snapshot'), true)['status']);
    }

    public function test_banner_schedules_use_inclusive_start_exclusive_end_and_deterministic_order_with_display_limit(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 20)->setTime(12, 0));
        $base = $this->createBanner(['status' => 'published', 'image' => UploadedFile::fake()->image('banner.jpg')]);
        foreach (range(1, 7) as $position) {
            HomepageBanner::create([...$base->only(['image_path', 'image_alt', 'link_label', 'link_path']),
                'title' => 'Banner '.$position, 'status' => 'published', 'position' => $position, 'starts_at' => now(), 'ends_at' => now()->addHour()]);
        }
        HomepageBanner::create(['title' => 'Future', 'image_path' => $base->image_path, 'status' => 'published', 'position' => 0, 'starts_at' => now()->addMinute()]);
        HomepageBanner::create(['title' => 'Expired', 'image_path' => $base->image_path, 'status' => 'published', 'position' => 0, 'ends_at' => now()]);
        $this->get('/')->assertInertia(fn (Assert $view) => $view->has('banners', 6)
            ->where('banners.0.title', 'Seasonal collection')->where('banners.1.title', 'Banner 1')->where('banners.5.title', 'Banner 5'));
        $this->travel(1)->hours();
        $this->get('/')->assertInertia(fn (Assert $view) => $view->has('banners', 2));
    }

    public function test_banner_links_and_schedule_inputs_are_validated(): void
    {
        $this->actingAs($this->admin);
        foreach (['https://evil.test', '//evil.test', '/\\evil.test', '/%2f%2fevil.test', 'javascript:alert(1)', "/products\nbad"] as $path) {
            $this->post('/admin/banners', $this->banner(['link_path' => $path]))->assertSessionHasErrors('link_path');
        }
        $this->post('/admin/banners', $this->banner(['link_label' => null]))->assertSessionHasErrors('link_label');
        $this->post('/admin/banners', $this->banner(['starts_at' => '2026-11-20T12:00', 'ends_at' => '2026-11-20T12:00']))->assertSessionHasErrors('ends_at');
        $this->post('/admin/banners', $this->banner(['position' => -1, 'status' => 'active']))->assertSessionHasErrors(['position', 'status']);
        $this->assertDatabaseCount('homepage_banners', 0);
        $this->post('/admin/banners', $this->banner(['link_path' => '/products?sort=newest&category=1']))->assertSessionHasNoErrors();
    }

    public function test_banner_replacement_preserves_old_assets_and_stale_edits_cannot_overwrite(): void
    {
        $banner = $this->createBanner(['image' => UploadedFile::fake()->image('old.png')]);
        $oldPath = $banner->image_path;
        $url = "/admin/banners/$banner->id";
        $this->put($url, $this->banner(['version' => 1]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('website_changes', 1);
        $this->post($url, $this->banner(['_method' => 'put', 'version' => 1, 'image' => UploadedFile::fake()->image('new.png')]))->assertSessionHasNoErrors();
        $this->assertNotSame($oldPath, $banner->fresh()->image_path);
        Storage::disk('public')->assertExists([$oldPath, $banner->fresh()->image_path]);
        $this->put($url, $this->banner(['version' => 1, 'title' => 'Stale']))->assertSessionHasErrors('version');
        $this->put($url, $this->banner())->assertSessionHasErrors('version');
        $this->assertSame(2, $banner->fresh()->version);
        $this->assertDatabaseCount('website_changes', 2);
    }
}
