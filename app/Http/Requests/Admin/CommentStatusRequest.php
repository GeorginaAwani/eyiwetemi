<?php

namespace App\Http\Requests\Admin;

use App\Enums\CommentAudience;
use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Moves a reviewer's note on. Only a top-level note from a reviewer can be moved.
 */
class CommentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Comment $comment */
        $comment = $this->route('comment');

        abort_unless($comment->audience === CommentAudience::Review && $comment->parent_id === null, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['open', 'accepted', 'rejected', 'resolved'])],
            'apply' => ['sometimes', 'boolean'],
        ];
    }
}
