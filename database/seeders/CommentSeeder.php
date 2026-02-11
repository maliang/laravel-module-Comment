<?php

namespace Modules\Comment\Database\Seeders;

use Illuminate\Database\Seeder;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class CommentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPermissions();
        $this->seedMenus();
    }

    protected function seedPermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');

        $permissions = [
            // 评论管理
            ['name' => 'comment', 'title' => '评论管理', 'module' => 'comment', 'sort' => 1],
            ['name' => 'comment.list', 'title' => '评论列表', 'module' => 'comment', 'parent' => 'comment', 'sort' => 1],
            ['name' => 'comment.update', 'title' => '编辑评论', 'module' => 'comment', 'parent' => 'comment', 'sort' => 2],
            ['name' => 'comment.delete', 'title' => '删除评论', 'module' => 'comment', 'parent' => 'comment', 'sort' => 3],
            ['name' => 'comment.audit', 'title' => '审核评论', 'module' => 'comment', 'parent' => 'comment', 'sort' => 4],
            ['name' => 'comment.reply', 'title' => '回复评论', 'module' => 'comment', 'parent' => 'comment', 'sort' => 5],

            // 评论设置
            ['name' => 'comment.setting', 'title' => '评论设置', 'module' => 'comment', 'sort' => 2],
            ['name' => 'comment.setting.view', 'title' => '查看设置', 'module' => 'comment', 'parent' => 'comment.setting', 'sort' => 1],
            ['name' => 'comment.setting.update', 'title' => '修改设置', 'module' => 'comment', 'parent' => 'comment.setting', 'sort' => 2],
        ];

        $parentIds = [];

        foreach ($permissions as $permission) {
            $parentName = $permission['parent'] ?? null;
            unset($permission['parent']);

            $permission['guard_name'] = $guard;
            if ($parentName && isset($parentIds[$parentName])) {
                $permission['parent_id'] = $parentIds[$parentName];
            }

            $created = Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $guard],
                $permission
            );

            $parentIds[$permission['name']] = $created->id;
        }
    }

    protected function seedMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $apiPrefix = '/' . ltrim(config('lartrix.api_prefix', 'api/admin'), '/');

        // 评论管理父菜单
        $commentMenu = Menu::firstOrCreate(
            ['name' => 'comment', 'guard_name' => $guard],
            [
                'guard_name' => $guard,
                'parent_id' => null,
                'name' => 'comment',
                'path' => '/comment',
                'redirect' => '/comment/list',
                'title' => '评论管理',
                'icon' => 'mdi:comment-multiple',
                'order' => 35,
                'component' => null,
                'permissions' => null,
                'keep_alive' => true,
                'use_json_renderer' => false,
                'schema_source' => null,
            ]
        );

        $menus = [
            ['name' => 'comment.list', 'path' => '/comment/list', 'title' => '评论列表', 'icon' => 'mdi:comment-text-multiple', 'order' => 1, 'schema_source' => $apiPrefix . '/comment/schema/list'],
            ['name' => 'comment.pending', 'path' => '/comment/pending', 'title' => '待审核评论', 'icon' => 'mdi:comment-alert', 'order' => 2, 'schema_source' => $apiPrefix . '/comment/schema/pending'],
            ['name' => 'comment.setting', 'path' => '/comment/setting', 'title' => '评论设置', 'icon' => 'mdi:cog', 'order' => 3, 'schema_source' => $apiPrefix . '/comment/schema/setting'],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(
                ['name' => $menu['name'], 'guard_name' => $guard],
                array_merge($menu, [
                    'guard_name' => $guard,
                    'parent_id' => $commentMenu->id,
                    'component' => null,
                    'permissions' => null,
                    'keep_alive' => true,
                    'use_json_renderer' => true,
                ])
            );
        }
    }
}
