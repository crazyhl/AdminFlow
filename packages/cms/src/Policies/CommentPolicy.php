<?php

namespace AdminFlow\CMS\Policies;

use AdminFlow\CMS\Models\Comment;
use AdminFlow\Core\Models\User;

final class CommentPolicy
{
    public function before(User $actor, string $ability): ?bool
    {
        return $actor->isSuperAdmin() ? true : null;
    }

    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission('cms.comments.moderate');
    }

    public function moderate(User $actor, Comment $comment): bool
    {
        return $actor->hasPermission('cms.comments.moderate');
    }

    public function delete(User $actor, Comment $comment): bool
    {
        return $actor->hasPermission('cms.comments.moderate');
    }
}
