<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommentAudience;
use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Hides a top-level reader comment, or shows it again. Only those can be hidden.
 */
class HideCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Comment $comment */
        $comment = $this->route('comment');

        abort_unless($comment->audience === CommentAudience::Public && $comment->parent_id === null, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'hidden' => ['required', 'boolean'],
        ];
    }
}
