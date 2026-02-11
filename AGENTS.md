# Comment 模块 - AI 代理开发指南

## 模块概述

**模块名称**：Comment  
**别名**：comment  
**类型**：Core 层模块  
**优先级**：0  
**描述**：评论模块，为其他模块提供通用评论功能

### 核心职责

1. **评论管理**：创建、查询、删除评论
2. **嵌套回复**：支持多级评论回复
3. **点赞功能**：评论点赞/取消点赞
4. **审核机制**：评论审核流程

## 核心功能

### HasComments Trait

为模型添加评论功能：

```php
use Modules\Comment\Traits\HasComments;

class Article extends Model
{
    use HasComments;
}
```

## 数据模型

### Comment

```php
- user_id: 用户ID
- parent_id: 父评论ID（null=顶级）
- commentable_type: 被评论对象类型
- commentable_id: 被评论对象ID
- content: 内容
- status: 状态（0=待审核，1=通过，2=拒绝）
- likes_count: 点赞数
- replies_count: 回复数
```

## 开发规范

```php
// ✅ 正确：使用 Trait
class Article extends Model
{
    use HasComments;
}
$comments = $article->comments()->root()->approved()->get();

// ❌ 错误：手动查询
$comments = Comment::where('commentable_type', 'article')->get();
```

## 相关文档

- [README.md](./README.md)
- [CLAUDE.md](./CLAUDE.md)
