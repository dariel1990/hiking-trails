<?php

namespace App\Http\Requests\Admin;

class UpdateLightsContestEntryRequest extends StoreLightsContestEntryRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::entryRules($this->route('contest'), $this->route('entry')->id);
    }
}
