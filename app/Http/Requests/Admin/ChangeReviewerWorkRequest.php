<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\ReviewerInvite;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Gives or takes one work from an invite or a reviewer. The invite must still be open, or the reviewer a reviewer.
 */
class ChangeReviewerWorkRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invite = $this->route('invite');
        $user = $this->route('user');

        if ($invite instanceof ReviewerInvite) {
            abort_unless($invite->accepted_at === null && $invite->cancelled_at === null, 404);
        }

        if ($user instanceof User) {
            abort_unless($user->role === UserRole::Reviewer, 404);
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'work' => ['required', 'string', Rule::exists('works', 'slug')],
            'on' => ['required', 'boolean'],
        ];
    }
}
