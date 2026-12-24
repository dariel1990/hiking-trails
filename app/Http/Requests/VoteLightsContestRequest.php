<?php

namespace App\Http\Requests;

use App\Models\LightsContest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class VoteLightsContestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Votes only exist for published contests, posted to their own type's page.
     */
    protected function prepareForValidation(): void
    {
        abort_unless($this->contest()->is_published && $this->contest()->type === $this->route('type'), 404);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $contest = $this->contest();

        return [
            'entry_id' => [
                'required',
                'integer',
                Rule::exists('lights_contest_entries', 'id')
                    ->where('lights_contest_id', $contest->id)
                    ->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $contest = $this->contest();

                if (! $contest->hasStarted()) {
                    $validator->errors()->add('entry_id', 'Voting has not opened yet.');
                } elseif ($contest->hasEnded()) {
                    $validator->errors()->add('entry_id', 'Voting has closed.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $noun = $this->contest()->wording('noun');

        return [
            'entry_id.required' => "Choose a {$noun} to vote for.",
            'entry_id.integer' => "Choose a {$noun} to vote for.",
            'entry_id.exists' => "That {$noun} is not part of this contest.",
        ];
    }

    private function contest(): LightsContest
    {
        return $this->route('contest');
    }
}
