<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebsiteSettingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Multipart FormData omits empty arrays.
        $this->mergeIfMissing(['social_links' => []]);
        // Encode the map as JSON in multipart forms so an empty map resets it
        // instead of being omitted by FormData. Ordinary JSON requests also work.
        $customizations = $this->input('template_customizations');
        if (is_string($customizations) && strlen($customizations) <= 32000) {
            $decoded = json_decode($customizations, true);
            if (is_array($decoded)) {
                $this->merge(['template_customizations' => $decoded]);
            }
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Admin;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $fonts = ['default', 'instrument', 'arial', 'verdana', 'trebuchet', 'georgia', 'times', 'mono',
            'poppins', 'roboto', 'open_sans', 'montserrat', 'nunito', 'dm_sans', 'raleway', 'lato', 'playfair_display', 'lora'];
        $fontRule = function (string $attribute, mixed $value, Closure $fail) use ($fonts): void {
            if (! in_array($value, $fonts, true) && (! is_string($value) || ! preg_match('/\Agoogle:[\p{L}\p{N}][\p{L}\p{N} -]{0,99}\z/u', $value))) {
                $fail('Choose an available font or enter a valid Google Font family name.');
            }
        };

        return [
            'website_name' => ['required', 'string', 'max:80'],
            'home_template' => ['sometimes', 'required', Rule::in(array_keys(config('home_templates')))],
            'template_customizations' => ['sometimes', 'array:'.implode(',', array_keys(config('home_templates'))), 'max:'.count(config('home_templates'))],
            'template_customizations.*' => ['array:font,heading_font,radius,light,dark'],
            'template_customizations.*.font' => ['nullable', 'string', 'max:107', $fontRule],
            'template_customizations.*.heading_font' => ['nullable', 'string', 'max:107', $fontRule],
            'template_customizations.*.radius' => ['nullable', 'integer', 'min:0', 'max:32'],
            'template_customizations.*.light' => ['array:background,text,muted,accent,accent_text,panel,border'],
            'template_customizations.*.dark' => ['array:background,text,muted,accent,accent_text,panel,border'],
            'template_customizations.*.light.*' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'template_customizations.*.dark.*' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'contact_email' => ['nullable', 'email', 'max:254'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[+0-9() .-]+$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'footer_information' => ['required', 'string', 'max:300'],
            'social_links' => ['present', 'array', 'max:6'],
            'social_links.*' => ['array:label,url'],
            'social_links.*.label' => ['required', 'string', 'max:40'],
            'social_links.*.url' => ['required', 'url:https', 'max:500', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && (parse_url($value, PHP_URL_USER) !== null || parse_url($value, PHP_URL_PASS) !== null || preg_match('/[\\\\\s\p{C}]/u', $value))) {
                    $fail(__('website.social_url'));
                }
            }],
            'logo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=2048,max_height=2048'],
            'favicon' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:512', 'dimensions:min_width=32,min_height=32,max_width=512,max_height=512,ratio=1/1'],
            'remove_logo' => ['required', 'boolean'],
            'remove_favicon' => ['required', 'boolean'],
            'version' => ['required', 'integer', 'min:1'],
        ];
    }
}
