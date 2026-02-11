<?php

namespace Modules\Comment\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Comment\Console\InstallCommand;

class CommentServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Comment';
    protected string $moduleNameLower = 'comment';

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            $this->moduleNameLower
        );
    }

    public function boot(): void
    {
        $this->registerConfig();
        $this->registerCommands();
        $this->loadMigrationsFrom(__DIR__ . '/../../database/migrations');
    }

    protected function registerConfig(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path($this->moduleNameLower . '.php'),
        ], 'comment-config');
    }

    protected function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    public function provides(): array
    {
        return [];
    }
}
