<?php

namespace Modules\Comment\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Uninstall extends Command
{
    protected $signature = 'comment:uninstall {--force : 强制执行}';
    protected $description = '卸载 Comment 模块';

    protected array $tables = [
        'comment_likes',
        'comments',
    ];

    protected array $permissionNames = [
        'comment',
        'comment.list',
        'comment.update',
        'comment.delete',
        'comment.audit',
        'comment.reply',
        'comment.setting',
        'comment.setting.view',
        'comment.setting.update',
    ];

    protected array $menuNames = [
        'comment.setting',
        'comment.pending',
        'comment.list',
        'comment',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Comment module...');
        $this->line('');

        if (!$this->option('force') && !$this->confirm('This will delete all comment data, permissions and menus. Continue?')) {
            return self::SUCCESS;
        }

        // 1. 删除数据库表
        $this->info('Step 1: Dropping tables...');
        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();

        // 3. 删除菜单
        $this->info('Step 3: Removing menus...');
        $this->removeMenus();

        $this->line('');
        $this->info('Comment module uninstalled successfully!');
        return self::SUCCESS;
    }

    protected function removePermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Permission::where('guard_name', $guard)
            ->whereIn('name', $this->permissionNames)
            ->delete();
        $this->line("  Removed {$count} permissions.");
    }

    protected function removeMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Menu::where('guard_name', $guard)
            ->whereIn('name', $this->menuNames)
            ->delete();
        $this->line("  Removed {$count} menus.");
    }
}
