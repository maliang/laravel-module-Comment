# Comment 模块

## 模块简介

Comment 是评论模块，为其他模块提供通用评论功能。作为 Core 层模块（priority=0），支持多态关联，任何模型都可以拥有评论功能。

### 核心特性

- **多态评论**：通过多态关联，任何模型都可以被评论
- **嵌套回复**：支持评论的回复和多级嵌套
- **点赞功能**：支持评论点赞
- **审核机制**：支持评论审核（待审核/已通过/已拒绝）
- **用户关联**：评论关联用户信息

## 使用示例

### 为模型添加评论功能

```php
use Modules\Comment\Traits\HasComments;

class Article extends Model
{
    use HasComments;
}

// 获取文章的所有评论
$comments = $article->comments()->root()->approved()->get();

// 评论数量
$count = $article->comments_count;
```

### 创建评论

```php
use Modules\Comment\Models\Comment;

// 创建顶级评论
$comment = Comment::create([
    'user_id' => $userId,
    'commentable_type' => 'article',
    'commentable_id' => $articleId,
    'content' => '这篇文章写得很好！',
    'status' => Comment::STATUS_APPROVED,
]);

// 创建回复
$reply = Comment::create([
    'user_id' => $userId,
    'parent_id' => $comment->id,
    'commentable_type' => 'article',
    'commentable_id' => $articleId,
    'content' => '我也这么认为！',
    'status' => Comment::STATUS_APPROVED,
]);
```

### 点赞评论

```php
use Modules\Comment\Models\CommentLike;

// 点赞
CommentLike::create([
    'comment_id' => $commentId,
    'user_id' => $userId,
]);

// 取消点赞
CommentLike::where('comment_id', $commentId)
    ->where('user_id', $userId)
    ->delete();

// 检查是否已点赞
$isLiked = $comment->isLikedBy($userId);
```

### 查询评论

```php
// 获取顶级评论（不包括回复）
$comments = Comment::where('commentable_type', 'article')
    ->where('commentable_id', $articleId)
    ->root()
    ->approved()
    ->with(['user', 'replies'])
    ->orderBy('created_at', 'desc')
    ->paginate(20);

// 获取评论的所有回复（递归）
$comment->load('allReplies');
```

## 数据模型

### Comment（评论）

- `user_id`：评论用户ID
- `parent_id`：父评论ID（null=顶级评论）
- `commentable_type`：被评论对象类型（多态）
- `commentable_id`：被评论对象ID
- `content`：评论内容
- `status`：状态（0=待审核，1=已通过，2=已拒绝）
- `likes_count`：点赞数
- `replies_count`：回复数
- `ip`：IP地址
- `user_agent`：User Agent

### CommentLike（评论点赞）

- `comment_id`：评论ID
- `user_id`：用户ID

## API 列表

```
GET    /api/comments                查询评论列表
POST   /api/comments                创建评论
DELETE /api/comments/{id}           删除评论
POST   /api/comments/{id}/like      点赞评论
DELETE /api/comments/{id}/like      取消点赞
```

## 配置

配置文件位于 `config/comment.php`：

```php
return [
    // 用户模型配置
    'user' => [
        'model' => \Modules\Member\Models\Member::class,
        'foreign_key' => 'user_id',
    ],
    
    // 是否需要审核
    'require_approval' => false,
    
    // 是否允许匿名评论
    'allow_anonymous' => false,
];
```

## 依赖关系

### 被依赖
- **ModuleMarket**：模块评论
- **其他业务模块**：文章、帖子等

### 依赖
- **Member**：用户关联（可配置）

## 注意事项

1. **XSS 防护**：评论内容需要过滤 XSS
2. **垃圾评论**：考虑添加验证码或频率限制
3. **嵌套层级**：建议限制回复的嵌套层级
4. **软删除**：评论删除建议使用软删除

## 许可证

本模块遵循项目整体许可证。
