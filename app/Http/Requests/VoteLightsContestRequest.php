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
        return [
            'entry_id.required' => 'Choose a house to vote for.',
            'entry_id.integer' => 'Choose a house to vote for.',
            'entry_id.exists' => 'That house is not part of this contest.',
        ];
    }

    private function contest(): LightsContest
    {
        return $this->route('contest');
    }
}
