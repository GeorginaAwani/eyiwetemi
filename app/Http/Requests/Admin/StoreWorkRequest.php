<?php

namespace App\Http\Requests\Admin;

use App\Enums\CollectionKind;
use App\Enums\WorkKind;
use App\Models\Work;
use App\Support\WorksAdmin;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * New work: a title no other work has (or none, to start it untitled), its kind, and (for a novel) a series or
 * (for a single piece) a collection.
 */
class StoreWorkRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:200', self::freeTitle(), self::notUntitledLabel()],
            'kind' => ['required', Rule::enum(WorkKind::class)],
            'collection_kind' => ['nullable', Rule::enum(CollectionKind::class)],
            'series_id' => ['nullable', 'integer', 'exists:series,id'],
            'collection_id' => ['nullable', 'integer', Rule::exists('works', 'id')->where('kind', WorkKind::Collection->value)],
            'new_collection' => ['nullable', 'string', 'max:200', self::freeTitle(), self::notUntitledLabel(), 'different:title'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_collection.different' => 'You already have a work called :input.',
        ];
    }

    /**
     * No two works share a title (spaces and capitals aside). A blank title is no title, so it is never taken.
     */
    public static function freeTitle(?Work $except = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($except): void {
            $taken = is_string($value) ? WorksAdmin::titleTaken($value, $except) : null;

            if ($taken) {
                $fail("You already have a work called {$taken->title}.");
            }
        };
    }

    /**
     * "Untitled #3" is how an untitled work is labelled, so a real title may not be that.
     */
    public static function notUntitledLabel(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && WorksAdmin::isUntitledLabel($value)) {
                $fail('That’s how untitled works are labelled. Pick another name, or leave it empty.');
            }
        };
    }
}
