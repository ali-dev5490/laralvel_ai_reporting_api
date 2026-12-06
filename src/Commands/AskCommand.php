<?php

declare(strict_types=1);

namespace AliDev\AiReports\Commands;

use AliDev\AiReports\Services\AiReportService;
use Illuminate\Console\Command;

class AskCommand extends Command
{
    protected $signature = 'ai-reports:ask {question} {--connection=} {--json}';

    protected $description = 'Ask a natural-language question and generate an AI report';

    public function handle(AiReportService $service): int
    {
        $question = (string) $this->argument('question');
        $result = $service->ask($question, $this->option('connection'));
        $payload = $result['payload'];

        if ($this->option('json')) {
            $this->line(json_encode($payload, JSON_PRETTY_PRINT));

            return self::SUCCESS;
        }

        $this->info($payload['title'] ?? 'Report');
        if (! empty($payload['summary'])) {
            $this->line($payload['summary']);
        }
        $this->table(
            array_column($payload['columns'] ?? [], 'key'),
            array_map(fn ($row) => array_values($row), array_slice($payload['rows'] ?? [], 0, 10))
        );

        return self::SUCCESS;
    }
}
