<?php

namespace App\Http\Requests;

use App\Support\Preferences;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One notice switched on or off, for the site or for email.
 */
class ChangeNotificationRequest extends FormRequest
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
            'key' => ['required', 'string', Rule::in(array_keys(Preferences::NOTIFICATION_DEFAULTS))],
            'on' => ['required', 'boolean'],
        ];
    }
}
