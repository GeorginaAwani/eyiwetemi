<?php

namespace App\Http\Requests\Admin;

use App\Models\Series;
use App\Support\WorksAdmin;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A series' name: no other series has it (the series being renamed excepted, when there is one).
 */
class SeriesNameRequest extends FormRequest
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
        /** @var Series|null $except */
        $except = $this->route('series');

        return [
            'name' => ['required', 'string', 'max:120', function (string $attribute, mixed $value, Closure $fail) use ($except): void {
                $clash = Series::query()
                    ->where('name_key', WorksAdmin::titleKey((string) $value))
                    ->when($except, fn ($query) => $query->whereKeyNot($except->id))
                    ->first();

                if ($clash) {
                    $fail("You already have a series called {$clash->name}.");
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Give it a name.',
        ];
    }
}
