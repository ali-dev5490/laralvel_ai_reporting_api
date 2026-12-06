<?php

declare(strict_types=1);

namespace AliDev\AiReports;

use AliDev\AiReports\Ai\AiDriverManager;
use AliDev\AiReports\Ai\AiPlanner;
use AliDev\AiReports\Ai\TableRanker;
use AliDev\AiReports\Commands\AskCommand;
use AliDev\AiReports\Commands\ScanCommand;
use AliDev\AiReports\Commands\SendScheduledCommand;
use AliDev\AiReports\Contracts\AiDriverInterface;
use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\Exports\ReportExporter;
use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\GraphQL\QueryFieldExtractor;
use AliDev\AiReports\GraphQL\SchemaBuilder;
use AliDev\AiReports\Rules\RuleEngine;
use AliDev\AiReports\Schema\SchemaMapRepository;
use AliDev\AiReports\Schema\SchemaScanner;
use AliDev\AiReports\Services\AiReportService;
use AliDev\AiReports\Services\AuditLogger;
use AliDev\AiReports\Services\ReportBuilder;
use AliDev\AiReports\Services\ScheduleService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AiReportsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-reports.php', 'ai-reports');

        $this->app->singleton(ProtectedDataPolicy::class);
        $this->app->singleton(SchemaScanner::class);
        $this->app->singleton(SchemaMapRepository::class);
        $this->app->singleton(QueryFieldExtractor::class);
        $this->app->singleton(SchemaBuilder::class);
        $this->app->singleton(GraphQlExecutor::class);
        $this->app->singleton(RuleEngine::class);
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(ReportBuilder::class);
        $this->app->singleton(ScheduleService::class);

        $this->app->singleton(AiDriverManager::class, function ($app) {
            return new AiDriverManager($app, $app['config']->get('ai-reports.ai', []));
        });

        $this->app->singleton(TableRanker::class);
        $this->app->singleton(AiPlanner::class);
        $this->app->singleton(ReportExporter::class);
        $this->app->singleton(AiReportService::class);

        $this->app->bind(AiDriverInterface::class, function ($app) {
            return $app->make(AiDriverManager::class)->driver();
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/ai-reports.php' => config_path('ai-reports.php'),
            ], 'ai-reports-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'ai-reports-migrations');

            $this->commands([
                ScanCommand::class,
                AskCommand::class,
                SendScheduledCommand::class,
            ]);
        }

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ai-reports');

        Gate::define('ai-reports.manage-rules', function ($user = null): bool {
            if ($user === null) {
                return false;
            }

            return method_exists($user, 'canManageAiReportRules')
                ? (bool) $user->canManageAiReportRules()
                : (bool) data_get($user, 'is_admin', false);
        });

        $this->app->booted(function (): void {
            if (! $this->app->runningInConsole()) {
                return;
            }

            $schedule = $this->app->make(Schedule::class);
            $schedule->command('ai-reports:send-scheduled')->everyMinute();
        });
    }
}
