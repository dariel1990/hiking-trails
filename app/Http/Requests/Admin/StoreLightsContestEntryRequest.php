<?php

namespace App\Http\Requests\Admin;

use App\Models\LightsContest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLightsContestEntryRequest extends FormRequest
{
    public const TMP_PHOTO_DIR = 'christmas-lights/tmp';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::entryRules($this->route('contest'));
    }

    /**
     * Rules shared by the create and update requests.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function entryRules(LightsContest $contest, ?int $ignoreId = null): array
    {
        $tmpPath = ['nullable', 'string', 'max:500', 'starts_with:'.self::TMP_PHOTO_DIR.'/', 'not_regex:/\.\./'];

        return [
            'entry_number' => [
                'required', 'integer', 'min:1', 'max:9999',
                Rule::unique('lights_contest_entries', 'entry_number')
                    ->where('lights_contest_id', $contest->id)
                    ->ignore($ignoreId),
            ],
            'display_name' => ['nullable', 'string', 'max:120'],
            'address' => [$contest->hasAddresses() ? 'required' : 'nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'show_address' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'photos_sync' => ['nullable', 'boolean'],
            'photos' => ['nullable', 'array', 'max:30'],
            'photos.*' => [function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_array($value) || (empty($value['id']) && empty($value['path']))) {
                    $fail('Each photo must be an existing photo or a new upload.');
                }
            }],
            'photos.*.id' => ['nullable', 'integer'],
            'photos.*.path' => $tmpPath,
            'photos.*.thumbnail_path' => $tmpPath,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entry_number.required' => 'Give the entry a number.',
            'entry_number.unique' => 'Another entry in this contest already has that number.',
            'address.required' => 'Enter the house address.',
            'latitude.required_with' => 'Pick the house on the map.',
            'longitude.required_with' => 'Pick the house on the map.',
            'photos.max' => 'An entry can have at most 30 photos.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function entryAttributes(): array
    {
        $hasAddresses = $this->route('contest')->hasAddresses();

        return [
            ...$this->safe()->only(['entry_number', 'display_name', 'description']),
            ...$hasAddresses ? $this->safe()->only(['address', 'latitude', 'longitude']) : [],
            'show_address' => $hasAddresses && $this->boolean('show_address'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
