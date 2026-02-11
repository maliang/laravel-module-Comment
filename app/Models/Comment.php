<?php

namespace Modules\Comment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Comment extends Model
{
    protected $table = 'comments';

    protected $fillable = [
        'user_id',
        'parent_id',
        'commentable_type',
        'commentable_id',
        'content',
        'status',
        'ip',
        'user_agent',
        'likes_count',
        'replies_count',
    ];

    protected $casts = [
        'status' => 'integer',
        'likes_count' => 'integer',
        'replies_count' => 'integer',
    ];

    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;   // 待审核
    const STATUS_APPROVED = 1;  // 已通过
    const STATUS_REJECTED = 2;  // 已拒绝

    /**
     * 评论所属对象（多态关联）
     */
    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * 评论用户
     */
    public function user(): BelongsTo
    {
        $model = config('comment.user.model', \Modules\Member\Models\Member::class);
        $foreignKey = config('comment.user.foreign_key', 'user_id');

        return $this->belongsTo($model, $foreignKey);
    }

    /**
     * 父评论
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * 子评论（回复）
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }

    /**
     * 所有子评论（递归）
     */
    public function allReplies(): HasMany
    {
        return $this->replies()->with('allReplies');
    }

    /**
     * 点赞记录
     */
    public function likes(): HasMany
    {
        return $this->hasMany(CommentLike::class, 'comment_id');
    }

    /**
     * 是否已通过审核
     */
    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    /**
     * 是否待审核
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * 作用域：已通过审核
     */
    public function scopeApproved($query)
    {
        return $query->where('status', self::STATUS_APPROVED);
    }

    /**
     * 作用域：待审核
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * 作用域：顶级评论
     */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * 检查用户是否已点赞
     */
    public function isLikedBy($userId): bool
    {
        return $this->likes()->where('user_id', $userId)->exists();
    }

    /**
     * 增加回复数
     */
    public function incrementRepliesCount(): void
    {
        $this->increment('replies_count');
    }

    /**
     * 减少回复数
     */
    public function decrementRepliesCount(): void
    {
        $this->decrement('replies_count');
    }
}
