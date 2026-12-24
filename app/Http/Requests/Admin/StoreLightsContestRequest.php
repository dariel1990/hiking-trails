<?php

namespace App\Http\Requests\Admin;

use App\Models\LightsContest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        return [
            'type' => ['sometimes', 'string', Rule::in(LightsContest::types())],
            ...self::contestRules(),
        ];
    }

    /**
     * Rules shared by the create and update requests. Dates are entered in
     * Smithers local time and may wait until the contest is published.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function contestRules(?int $ignoreId = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('lights_contests', 'slug')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:2000'],
            'photo_credit' => ['nullable', 'string', 'max:255'],
            'voting_starts_at' => ['nullable', 'required_if_accepted:is_published', 'date'],
            'voting_ends_at' => [
                'nullable',
                'required_if_accepted:is_published',
                'date',
                Rule::when(fn ($input) => filled($input->voting_starts_at), ['after:voting_starts_at']),
            ],
            'is_published' => ['boolean'],
            'results_published' => ['boolean'],
        ];
    }

    /**
     * The truck parade waits as a draft for permission to use the photos, so its
     * dates may have passed by the time it is published.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $contest = $this->route('contest');
                $type = $contest?->type ?? $this->input('type');
                $isBeingPublished = $this->boolean('is_published') && ! $contest?->is_published;

                if ($type !== LightsContest::TYPE_TRUCK_PARADE || ! $isBeingPublished || $this->boolean('results_published')) {
                    return;
                }

                if ($this->localToUtc('voting_ends_at')->isPast()) {
                    $validator->errors()->add('voting_ends_at', 'This closing date has already passed. Choose a new one before publishing.');
                }
            },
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
            'voting_starts_at.required_if_accepted' => 'Choose when voting opens before publishing.',
            'voting_ends_at.required_if_accepted' => 'Choose when voting closes before publishing.',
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
        return [
            ...$this->safe()->except(['voting_starts_at', 'voting_ends_at']),
            'voting_starts_at' => $this->localToUtc('voting_starts_at'),
            'voting_ends_at' => $this->localToUtc('voting_ends_at'),
            'is_published' => $this->boolean('is_published'),
            'results_published' => $this->boolean('results_published'),
        ];
    }

    private function localToUtc(string $field): ?Carbon
    {
        return filled($this->input($field))
            ? Carbon::parse($this->input($field), config('app.local_timezone'))->utc()
            : null;
    }
}
