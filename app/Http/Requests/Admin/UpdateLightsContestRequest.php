<?php

namespace App\Http\Requests\Admin;

class UpdateLightsContestRequest extends StoreLightsContestRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return self::contestRules($this->route('contest')->id);
    }
}
