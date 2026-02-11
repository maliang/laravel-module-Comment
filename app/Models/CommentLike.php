<?php

namespace Modules\Comment\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentLike extends Model
{
    protected $table = 'comment_likes';

    protected $fillable = [
        'comment_id',
        'user_id',
    ];

    /**
     * 关联评论
     */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'comment_id');
    }

    /**
     * 关联用户
     */
    public function user(): BelongsTo
    {
        $model = config('comment.user.model', \Modules\Member\Models\Member::class);
        return $this->belongsTo($model, 'user_id');
    }
}
