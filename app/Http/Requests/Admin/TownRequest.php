<?php

namespace App\Http\Requests\Admin;

use App\Support\TownLandingPath;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TownRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('towns', 'slug')->ignore($this->route('town'))],
            'province' => ['required', 'string', 'max:255'],
            'province_code' => ['required', 'string', 'max:8'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_km' => ['required', 'integer', 'min:1', 'max:500'],
            'map_zoom' => ['required', 'integer', 'min:1', 'max:20'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'intro' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'hero_image' => ['nullable', 'image', 'max:51200'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'is_indexable' => ['nullable', 'in:auto,index,noindex'],
            'landing_path' => [
                'nullable',
                'string',
                'max:64',
                'regex:/^'.TownLandingPath::PATTERN.'$/',
                Rule::unique('towns', 'landing_path')->ignore($this->route('town')),
                function (string $attribute, mixed $value, Closure $fail) {
                    if (is_string($value) && TownLandingPath::isReserved($value)) {
                        $fail("/{$value} is already used by another page. Choose a different landing path.");
                    }
                },
            ],
            'branding_enabled' => ['boolean'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'logo_on_dark' => ['nullable', 'image', 'mimes:png,webp', 'max:5120'],
            'color_secondary' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'color_accent' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'welcome_line' => ['nullable', 'string', 'max:255'],
            'hero_credit' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'radius_km.max' => 'A town radius above 500 km would claim trails from every other town.',
            'slug.alpha_dash' => 'The slug may only contain letters, numbers, dashes and underscores.',
            'color.regex' => 'The map colour must be a 6-digit hex value such as #2C5F5D.',
            'color_secondary.regex' => 'The secondary colour must be a 6-digit hex value such as #193634.',
            'color_accent.regex' => 'The accent colour must be a 6-digit hex value such as #E87B35.',
            'landing_path.regex' => 'The landing path may only contain lowercase letters, numbers and single dashes.',
            'landing_path.unique' => 'Another town already uses this landing path.',
            'logo_on_dark.mimes' => 'The logo for dark backgrounds must be a PNG or WebP, so its background can be transparent.',
        ];
    }

    /**
     * Landing paths are stored lowercase so /Houston and /houston can't both exist.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('landing_path'))) {
            $this->merge(['landing_path' => strtolower(trim($this->input('landing_path'), " /\t\n"))]);
        }
    }
}
