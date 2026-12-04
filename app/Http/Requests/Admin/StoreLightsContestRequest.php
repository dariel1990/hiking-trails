<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StoreLightsContestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? str($this->input('slug'))->slug()->toString() : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::contestRules();
    }

    /**
     * Rules shared by the create and update requests. Dates are entered in Smithers local time.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function contestRules(?int $ignoreId = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('lights_contests', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'voting_starts_at' => ['required', 'date'],
            'voting_ends_at' => ['required', 'date', 'after:voting_starts_at'],
            'is_published' => ['boolean'],
            'results_published' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Give the contest a title.',
            'slug.alpha_dash' => 'The web address may only contain letters, numbers and dashes.',
            'slug.unique' => 'Another contest already uses that web address.',
            'voting_starts_at.required' => 'Choose when voting opens.',
            'voting_ends_at.required' => 'Choose when voting closes.',
            'voting_ends_at.after' => 'Voting must close after it opens.',
        ];
    }

    /**
     * The validated attributes, with local-time dates converted to UTC for storage.
     *
     * @return array<string, mixed>
     */
    public function contestAttributes(): array
    {
        $timezone = config('app.local_timezone');

        return [
            ...$this->safe()->except(['voting_starts_at', 'voting_ends_at']),
            'voting_starts_at' => Carbon::parse($this->validated('voting_starts_at'), $timezone)->utc(),
            'voting_ends_at' => Carbon::parse($this->validated('voting_ends_at'), $timezone)->utc(),
            'is_published' => $this->boolean('is_published'),
            'results_published' => $this->boolean('results_published'),
        ];
    }
}
