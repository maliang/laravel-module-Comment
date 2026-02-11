<?php

namespace Modules\Comment\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Comment\Models\Comment;
use Modules\Comment\Models\CommentLike;

class CommentController extends Controller
{
    /**
     * 获取评论列表
     */
    public function index(Request $request)
    {
        $request->validate([
            'commentable_type' => 'required|string',
            'commentable_id' => 'required|integer',
        ]);

        $query = Comment::query()
            ->where('commentable_type', $request->input('commentable_type'))
            ->where('commentable_id', $request->input('commentable_id'))
            ->approved()
            ->root()
            ->with(['user', 'replies.user'])
            ->withCount('replies')
            ->orderByDesc('created_at');

        $comments = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $comments,
        ]);
    }

    /**
     * 创建评论
     */
    public function store(Request $request)
    {
        $settings = config('comment.settings', []);

        $request->validate([
            'commentable_type' => 'required|string',
            'commentable_id' => 'required|integer',
            'content' => 'required|string|min:' . ($settings['min_length'] ?? 1) . '|max:' . ($settings['max_length'] ?? 1000),
            'parent_id' => 'nullable|integer|exists:comments,id',
        ]);

        $user = $this->getUser($request);

        // 检查是否允许匿名评论
        if (!$user && !($settings['allow_anonymous'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => '请先登录',
            ], 401);
        }

        // 检查评论间隔
        if ($user && ($settings['interval'] ?? 0) > 0) {
            $lastComment = Comment::where('user_id', $user->id)
                ->orderByDesc('created_at')
                ->first();

            if ($lastComment && $lastComment->created_at->diffInSeconds(now()) < $settings['interval']) {
                return response()->json([
                    'success' => false,
                    'message' => '评论太频繁，请稍后再试',
                ], 429);
            }
        }

        // 检查嵌套层级
        $parentId = $request->input('parent_id');
        if ($parentId && ($settings['max_depth'] ?? 0) > 0) {
            $depth = $this->getCommentDepth($parentId);
            if ($depth >= $settings['max_depth']) {
                return response()->json([
                    'success' => false,
                    'message' => '回复层级已达上限',
                ], 400);
            }
        }

        $needModeration = $settings['moderation'] ?? false;

        $comment = Comment::create([
            'user_id' => $user?->id,
            'parent_id' => $parentId,
            'commentable_type' => $request->input('commentable_type'),
            'commentable_id' => $request->input('commentable_id'),
            'content' => $request->input('content'),
            'status' => $needModeration ? Comment::STATUS_PENDING : Comment::STATUS_APPROVED,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        // 更新父评论的回复数
        if ($parentId) {
            Comment::find($parentId)?->incrementRepliesCount();
        }

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => $needModeration ? '评论已提交，等待审核' : '评论成功',
            'data' => $comment,
        ]);
    }

    /**
     * 删除评论
     */
    public function destroy(Request $request, int $id)
    {
        $user = $this->getUser($request);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => '请先登录',
            ], 401);
        }

        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => '评论不存在',
            ], 404);
        }

        if ($comment->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => '无权删除此评论',
            ], 403);
        }

        // 更新父评论的回复数
        if ($comment->parent_id) {
            Comment::find($comment->parent_id)?->decrementRepliesCount();
        }

        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => '删除成功',
        ]);
    }

    /**
     * 点赞/取消点赞
     */
    public function like(Request $request, int $id)
    {
        $user = $this->getUser($request);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => '请先登录',
            ], 401);
        }

        $comment = Comment::find($id);

        if (!$comment) {
            return response()->json([
                'success' => false,
                'message' => '评论不存在',
            ], 404);
        }

        $like = CommentLike::where('comment_id', $id)
            ->where('user_id', $user->id)
            ->first();

        if ($like) {
            // 取消点赞
            $like->delete();
            $comment->decrement('likes_count');

            return response()->json([
                'success' => true,
                'message' => '取消点赞',
                'data' => ['liked' => false, 'likes_count' => $comment->fresh()->likes_count],
            ]);
        }

        // 点赞
        CommentLike::create([
            'comment_id' => $id,
            'user_id' => $user->id,
        ]);
        $comment->increment('likes_count');

        return response()->json([
            'success' => true,
            'message' => '点赞成功',
            'data' => ['liked' => true, 'likes_count' => $comment->fresh()->likes_count],
        ]);
    }

    /**
     * 获取当前用户
     */
    protected function getUser(Request $request)
    {
        // 优先使用 member guard
        if (auth()->guard('member')->check()) {
            return auth()->guard('member')->user();
        }

        return $request->user();
    }

    /**
     * 获取评论深度
     */
    protected function getCommentDepth(int $parentId): int
    {
        $depth = 0;
        $comment = Comment::find($parentId);

        while ($comment && $comment->parent_id) {
            $depth++;
            $comment = $comment->parent;
        }

        return $depth + 1;
    }
}
