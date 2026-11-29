<?php

namespace App\Http\Requests\Admin;

use App\Models\Notice;
use App\Support\SiteChrome;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

/**
 * A site notice's text, link, start and end. A notice that is no longer up or scheduled can't be changed, which is
 * answered before its fields are checked.
 */
class SiteNoticeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $notice = $this->route('notice');

        if ($notice instanceof Notice && ! $notice->isCurrent()) {
            throw new HttpResponseException(response()->json(['message' => 'Only a notice that is up or scheduled can be changed.'], 409));
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:70'],
            'link' => ['nullable', 'string', Rule::in(['', ...SiteChrome::noticeTargets()])],
            'starts' => ['required', 'string', 'regex:/^(now|\d{4}-\d{2}-\d{2})$/'],
            'ends' => ['nullable', 'array'],
            'ends.day' => ['required_with:ends', 'date_format:Y-m-d'],
            'ends.time' => ['required_with:ends', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'text.required' => 'Write the notice first.',
            'text.max' => 'Keep the notice to 70 characters.',
        ];
    }
}
