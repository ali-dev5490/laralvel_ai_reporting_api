<?php

declare(strict_types=1);

namespace Workbench\App\Http\Controllers;

use AliDev\AiReports\Core\ProtectedDataPolicy;
use AliDev\AiReports\GraphQL\SchemaBuilder;
use AliDev\AiReports\Models\AiReportLog;
use AliDev\AiReports\Models\AiReportRule;
use AliDev\AiReports\Models\AiReportSchedule;
use AliDev\AiReports\Schema\SchemaMapRepository;
use AliDev\AiReports\Services\AiReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Workbench\App\ReportPrompts;

class DemoController extends Controller
{
    public function __construct(
        private readonly AiReportService $aiReportService,
        private readonly SchemaMapRepository $schemaMapRepository,
        private readonly SchemaBuilder $schemaBuilder,
        private readonly ProtectedDataPolicy $protectedDataPolicy,
    ) {}

    public function report(Request $request, string $slug): View
    {
        $def = collect(ReportPrompts::all())->firstWhere('slug', $slug) ?? ReportPrompts::all()[0];
        $result = $this->aiReportService->ask($def['prompt'], null, (object) ['id' => 1, 'role' => 'admin']);

        return view('workbench::demo.report', [
            'def' => $def,
            'payload' => $result['payload'],
            'report' => $result['report'],
            'dark' => $request->string('theme')->toString() === 'dark',
        ]);
    }

    public function schema(): View
    {
        $map = $this->schemaMapRepository->getOrScan();

        return view('workbench::demo.schema', ['map' => $map, 'sdl' => $this->schemaBuilder->toSdl($map)]);
    }

    public function rules(): View
    {
        return view('workbench::demo.rules', ['rules' => AiReportRule::query()->orderBy('id')->get()]);
    }

    public function schedules(): View
    {
        return view('workbench::demo.schedules', ['schedules' => AiReportSchedule::query()->with('report')->get()]);
    }

    public function security(): View
    {
        $raw = [
            ['field' => 'password', 'raw' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'],
            ['field' => 'card_number', 'raw' => '4111111111111111'],
            ['field' => 'cvv', 'raw' => '737'],
            ['field' => 'cnic', 'raw' => '42101-1234567-1'],
            ['field' => 'api_token', 'raw' => 'demo_api_token_redacted_not_a_real_secret'],
            ['field' => 'encrypted_note', 'raw' => base64_encode(json_encode(['iv' => 'x', 'value' => 'y', 'mac' => 'z']))],
        ];
        $rows = array_map(fn (array $row) => [...$row, 'safe' => $this->protectedDataPolicy->filterOutputValue($row['raw'], $row['field'])], $raw);

        return view('workbench::demo.security', ['rows' => $rows, 'logs' => AiReportLog::query()->orderByDesc('id')->limit(5)->get()]);
    }

    public function email(): View
    {
        $result = $this->aiReportService->ask('Weekly sales scheduled email digest preview', null, (object) ['id' => 1]);

        return view('workbench::demo.email', ['payload' => $result['payload'], 'report' => $result['report']]);
    }
}
