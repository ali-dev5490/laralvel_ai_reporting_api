<?php

declare(strict_types=1);

namespace AliDev\AiReports\Services;

use AliDev\AiReports\Ai\AiPlanner;
use AliDev\AiReports\Exports\ReportExporter;
use AliDev\AiReports\GraphQL\GraphQlExecutor;
use AliDev\AiReports\Models\AiReport;
use AliDev\AiReports\Schema\SchemaMapRepository;
use Illuminate\Support\Str;

class AiReportService
{
    public function __construct(
        private readonly SchemaMapRepository $schemaMapRepository,
        private readonly AiPlanner $planner,
        private readonly ReportBuilder $reportBuilder,
        private readonly GraphQlExecutor $graphQlExecutor,
        private readonly AuditLogger $auditLogger,
        private readonly ReportExporter $exporter,
    ) {}

    /**
     * @return array{report: AiReport, payload: array<string, mixed>}
     */
    public function ask(string $question, ?string $connection = null, mixed $user = null): array
    {
        $started = microtime(true);
        $map = $this->schemaMapRepository->getOrScan($connection);

        $planned = $this->planner->planAndValidate($question, $map, $user);
        $payload = $this->reportBuilder->build(
            $question,
            $planned['plan'],
            $planned['result'],
            (microtime(true) - $started) * 1000,
        );

        $report = AiReport::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => data_get($user, 'id'),
            'question' => $question,
            'title' => $payload['title'],
            'summary' => $payload['summary'],
            'columns' => $payload['columns'],
            'rows' => $payload['rows'],
            'totals' => $payload['totals'],
            'chart_type' => $payload['chart']['type'] ?? 'table',
            'meta' => $payload['meta'],
            'graphql_query' => $planned['plan']['graphql_query'] ?? null,
            'graphql_variables' => $planned['plan']['variables'] ?? [],
        ]);

        $this->auditLogger->log('report.created', ['report_id' => $report->id, 'question' => $question], data_get($user, 'id'));

        return ['report' => $report, 'payload' => $payload];
    }

    public function rerun(AiReport $report, mixed $user = null): array
    {
        $map = $this->schemaMapRepository->getOrScan();
        $started = microtime(true);
        $result = $this->graphQlExecutor->execute(
            $map,
            (string) $report->graphql_query,
            (array) ($report->graphql_variables ?? []),
            $user,
        );

        $payload = $this->reportBuilder->build(
            $report->question,
            [
                'graphql_query' => $report->graphql_query,
                'variables' => $report->graphql_variables,
                'report_spec' => ['title' => $report->title, 'chart_type' => $report->chart_type],
                'summary' => $report->summary,
            ],
            $result,
            (microtime(true) - $started) * 1000,
        );

        $report->update([
            'rows' => $payload['rows'],
            'totals' => $payload['totals'],
            'meta' => $payload['meta'],
        ]);

        $this->auditLogger->log('report.rerun', ['report_id' => $report->id], data_get($user, 'id'));

        return ['report' => $report->fresh(), 'payload' => $payload];
    }

    public function export(AiReport $report, string $format): string
    {
        return $this->exporter->export($report, $format);
    }
}
