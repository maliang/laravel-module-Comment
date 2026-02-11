<?php

namespace Modules\Comment\Traits;

use Modules\Comment\Models\Comment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * 可评论 Trait
 * 在需要评论功能的模型中使用
 */
trait HasComments
{
    /**
     * 获取所有评论
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    /**
     * 获取已通过审核的评论
     */
    public function approvedComments(): MorphMany
    {
        return $this->comments()->approved();
    }

    /**
     * 获取顶级评论（已通过审核）
     */
    public function rootComments(): MorphMany
    {
        return $this->comments()->approved()->root()->orderByDesc('created_at');
    }

    /**
     * 获取评论数量
     */
    public function getCommentsCountAttribute(): int
    {
        return $this->comments()->approved()->count();
    }

    /**
     * 添加评论
     */
    public function addComment(array $data, $userId = null): Comment
    {
        $settings = config('comment.settings', []);
        $needModeration = $settings['moderation'] ?? false;

        return $this->comments()->create([
            'user_id' => $userId,
            'parent_id' => $data['parent_id'] ?? null,
            'content' => $data['content'],
            'status' => $needModeration ? Comment::STATUS_PENDING : Comment::STATUS_APPROVED,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
