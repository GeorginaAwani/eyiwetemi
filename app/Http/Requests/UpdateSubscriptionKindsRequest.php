<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The kinds of new work a reader wants by email, from the emails page: at least one of the kinds she can ask for.
 */
class UpdateSubscriptionKindsRequest extends FormRequest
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
        return [
            'kinds' => ['required', 'array', 'min:1'],
            'kinds.*' => ['string', Rule::in(SubscribeRequest::KINDS)],
        ];
    }
}
