<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $demoDb = getenv('DB_DATABASE');
        if (is_string($demoDb) && $demoDb !== '' && is_file($demoDb)) {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $demoDb,
            ]);
        }

        config([
            'ai-reports.routes.middleware' => ['web'],
            'ai-reports.ai.driver' => 'fake',
            'cache.default' => 'array',
        ]);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'workbench');
    }
}
