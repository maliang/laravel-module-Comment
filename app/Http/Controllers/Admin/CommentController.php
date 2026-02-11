<?php

namespace Modules\Comment\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Popconfirm, Tag, Ellipsis};
use Lartrix\Schema\Components\Business\CrudPage;
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Comment\Models\Comment;

class CommentController extends CrudController
{
    protected function getModelClass(): string
    {
        return Comment::class;
    }

    protected function getResourceName(): string
    {
        return '评论';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['user'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where('content', 'like', "%{$keyword}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('commentable_type')) {
            $query->where('commentable_type', $request->input('commentable_type'));
        }
    }

    protected function getUpdateRules(int $id): array
    {
        return [
            'status' => 'required|integer|in:0,1,2',
        ];
    }

    public function updateStatus(Request $request, $id)
    {
        $model = $this->getModelClass()::findOrFail($id);
        $model->update(['status' => $request->input('status')]);
        return success('状态更新成功');
    }

    protected function listUi(): array
    {
        $statusOptions = [
            ['label' => '待审核', 'value' => Comment::STATUS_PENDING],
            ['label' => '已通过', 'value' => Comment::STATUS_APPROVED],
            ['label' => '已拒绝', 'value' => Comment::STATUS_REJECTED],
        ];

        $schema = CrudPage::make('评论管理')
            ->apiPrefix('/api/admin/comment/comments')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'user.nickname', 'title' => '用户', 'width' => 120, 'slot' => [
                    Ellipsis::make()->props(['tooltip' => true])->children('{{ slotData.row.user?.nickname || slotData.row.user?.username || "匿名" }}'),
                ]],
                ['key' => 'content', 'title' => '内容', 'width' => 300, 'slot' => [
                    Ellipsis::make()->props(['lineClamp' => 2, 'tooltip' => true])->children('{{ slotData.row.content }}'),
                ]],
                ['key' => 'commentable_type', 'title' => '评论对象', 'width' => 150, 'slot' => [
                    Tag::make()->props(['type' => 'info'])->children('{{ slotData.row.commentable_type?.split("\\\\").pop() || "-" }}'),
                ]],
                ['key' => 'likes_count', 'title' => '点赞', 'width' => 80],
                ['key' => 'replies_count', 'title' => '回复', 'width' => 80],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()
                        ->props([
                            'type' => '{{ slotData.row.status === 1 ? "success" : (slotData.row.status === 2 ? "error" : "warning") }}',
                        ])
                        ->children('{{ slotData.row.status === 1 ? "已通过" : (slotData.row.status === 2 ? "已拒绝" : "待审核") }}'),
                ]],
                ['key' => 'ip', 'title' => 'IP', 'width' => 140],
                ['key' => 'created_at', 'title' => '评论时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->type('success')
                            ->if('slotData.row.status !== 1')
                            ->on('click',
                                FetchAction::make('/api/admin/comment/comments/{{ slotData.row.id }}')
                                    ->put()
                                    ->body(['action_type' => 'status', 'status' => Comment::STATUS_APPROVED])
                                    ->then([CallAction::make('$message.success', ['已通过']), CallAction::make('loadData')])
                            )
                            ->text('通过'),
                        Button::make()->size('small')->type('warning')
                            ->if('slotData.row.status !== 2')
                            ->on('click',
                                FetchAction::make('/api/admin/comment/comments/{{ slotData.row.id }}')
                                    ->put()
                                    ->body(['action_type' => 'status', 'status' => Comment::STATUS_REJECTED])
                                    ->then([CallAction::make('$message.success', ['已拒绝']), CallAction::make('loadData')])
                            )
                            ->text('拒绝'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/comment/comments/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '搜索评论内容', 'clearable' => true])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '全部状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
            ]);

        return success($schema->build());
    }
}
