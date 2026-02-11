# Comment 模块 - Claude 开发指令

## 工作流偏好

1. **使用 Trait**：为模型添加评论功能时使用 `HasComments` Trait
2. **XSS 防护**：评论内容必须过滤 XSS
3. **嵌套控制**：限制回复的嵌套层级

## 特定约束

### 必须遵守

1. **内容过滤**：评论内容必须过滤 XSS
2. **权限检查**：用户只能删除自己的评论
3. **审核机制**：根据配置决定是否需要审核

### 禁止操作

1. 不要存储未过滤的用户输入
2. 不要允许无限嵌套回复
3. 不要跳过权限检查

## 代码风格

```php
// ✅ 正确
use Modules\Comment\Traits\HasComments;

class Article extends Model
{
    use HasComments;
}

// ❌ 错误
// 手动实现评论关联
```

---

**最后更新**：2026-02-09
