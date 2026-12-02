<?php

namespace App\Models;

use Database\Factories\CharacterLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['character_id', 'other_character_id', 'label'])]
class CharacterLink extends Model
{
    /** @use HasFactory<CharacterLinkFactory> */
    use HasFactory;

    /** @return BelongsTo<Character, $this> */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class, 'character_id');
    }

    /**
     * Both directions of one link: this row, and the row that points back.
     */
    #[Scope]
    protected function bothWays(Builder $query, CharacterLink $link): void
    {
        $query->where(fn (Builder $pair) => $pair->where('character_id', $link->character_id)->where('other_character_id', $link->other_character_id))
            ->orWhere(fn (Builder $pair) => $pair->where('character_id', $link->other_character_id)->where('other_character_id', $link->character_id));
    }
}
