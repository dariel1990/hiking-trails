<?php

namespace App\Http\Requests\Api;

use App\Models\Subscription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IosTrialRefusalRequest extends FormRequest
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
            'productId' => ['required', 'string', Rule::in(Subscription::OFFLINE_PRODUCT_IDS)],
            'transactionId' => ['required', 'string', 'max:64', 'regex:/^[0-9A-Za-z-]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'productId.in' => 'That plan is not available.',
            'transactionId.regex' => 'The App Store customer ID is not valid.',
        ];
    }
}
