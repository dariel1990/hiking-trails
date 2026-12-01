<?php

namespace App\Http\Requests\Admin;

use App\Models\Business;
use App\Models\TownSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TownSectionRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'anchor' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('town_sections', 'anchor')
                    ->where('town_id', $this->route('town')->id)
                    ->ignore($this->route('section')),
            ],
            'icon' => ['nullable', 'string', 'max:64', 'regex:/^[a-z0-9 -]+$/'],
            'body' => ['nullable', 'string', 'max:10000'],
            'image_1' => ['nullable', 'image', 'max:20480'],
            'image_2' => ['nullable', 'image', 'max:20480'],
            'image_credit' => ['nullable', 'string', 'max:255'],
            'remove_image_1' => ['boolean'],
            'remove_image_2' => ['boolean'],
            'listing_type' => ['required', Rule::in(array_keys(TownSection::listingTypes()))],
            'activities' => ['nullable', 'array'],
            'activities.*' => ['string', Rule::exists('activity_types', 'slug')],
            'business_types' => ['nullable', 'array'],
            'business_types.*' => ['string', Rule::in(array_keys(Business::getBusinessTypes()))],
            'app_link_label' => ['nullable', 'string', 'max:255'],
            'app_link_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/|https:\/\/)/'],
            'external_label' => ['nullable', 'string', 'max:255'],
            'external_url' => ['nullable', 'url', 'max:255'],
            'is_visible' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'anchor.regex' => 'The anchor may only contain lowercase letters, numbers and single dashes.',
            'anchor.unique' => 'Another section on this page already uses this anchor.',
            'icon.regex' => 'Use a Font Awesome class such as "fas fa-person-hiking".',
            'app_link_url.regex' => 'The app link must be a path on this site (starting with /) or an https:// URL.',
        ];
    }

    /**
     * The anchor defaults to the title, so admins rarely need to touch it.
     */
    protected function prepareForValidation(): void
    {
        $anchor = $this->input('anchor') ?: $this->input('title');

        $this->merge(['anchor' => Str::slug((string) $anchor)]);
    }
}
