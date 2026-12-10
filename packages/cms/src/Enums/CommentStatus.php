<?php

namespace AdminFlow\CMS\Enums;

enum CommentStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case SPAM = 'spam';
    case DELETED = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => '待审核',
            self::APPROVED => '已通过',
            self::SPAM => '垃圾评论',
            self::DELETED => '已删除',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::PENDING => 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
            self::APPROVED => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
            self::SPAM => 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
            self::DELETED => 'bg-stone-200/70 text-stone-700 dark:bg-stone-800 dark:text-stone-300',
        };
    }

    public function isPublic(): bool
    {
        return $this === self::APPROVED;
    }
}
