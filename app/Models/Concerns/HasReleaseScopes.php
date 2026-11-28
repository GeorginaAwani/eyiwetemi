<?php

namespace App\Models\Concerns;

use App\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publishing by time: what readers can see, and what is scheduled and waiting for its time to come.
 */
trait HasReleaseScopes
{
    /**
     * Published, and their time has come: what readers can open.
     */
    #[Scope]
    protected function released(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Published)->where('published_at', '<=', now());
    }

    /**
     * Scheduled, and their time has come: waiting to go out.
     */
    #[Scope]
    protected function dueToPublish(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Scheduled)->where('scheduled_at', '<=', now());
    }
}
