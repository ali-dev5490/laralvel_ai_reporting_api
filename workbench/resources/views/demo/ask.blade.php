@extends('workbench::demo.layout')

@section('title', 'Ask a question')

@section('content')
<div class="grid gap-6">
    <section class="rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm">
        <label class="text-sm font-medium">Natural language question</label>
        <div class="mt-2 flex gap-3">
            <input readonly class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-4 py-3" value="Show active classified ads with prices in Pakistan" />
            <button class="rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white px-6 py-3 font-medium shadow-lg shadow-indigo-600/25">Generate report</button>
        </div>
        <p class="text-xs text-emerald-600 dark:text-emerald-400 mt-2">Served by AiReportService::ask() against seeded SQLite data.</p>
    </section>

    <div class="flex flex-wrap gap-3">
        <span class="rounded-xl border px-4 py-2 text-sm font-medium">CSV</span>
        <span class="rounded-xl border px-4 py-2 text-sm font-medium">Excel</span>
        <span class="rounded-xl border px-4 py-2 text-sm font-medium">PDF</span>
        <span class="ml-auto text-sm text-slate-500 self-center">ID: {{ $report->uuid }}</span>
    </div>

    <div class="grid xl:grid-cols-3 gap-6">
        <section class="xl:col-span-2 rounded-2xl border bg-white dark:bg-slate-900 p-6 shadow-sm">
            <h2 class="text-xl font-semibold">{{ $payload['title'] ?? 'Report' }}</h2>
            <p class="text-sm text-slate-500 mb-4">{{ $totalAds }} rows · avg PKR {{ number_format($avgPrice * 1000000) }}</p>
            <canvas id="priceChart" height="110" class="mb-6"></canvas>
            <table class="w-full text-sm border rounded-xl overflow-hidden">
                <thead class="bg-slate-100 dark:bg-slate-800 text-left">
                    <tr>
                        @foreach($payload['columns'] ?? [] as $col)
                            <th class="px-4 py-3">{{ $col['label'] ?? $col['key'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($payload['rows'] ?? [] as $row)
                        <tr class="border-t">
                            @foreach($payload['columns'] ?? [] as $col)
                                <td class="px-4 py-3">{{ data_get($row, $col['key']) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr class="border-t bg-indigo-50 dark:bg-indigo-950/40 font-medium">
                        <td class="px-4 py-3" colspan="{{ max(1, count($payload['columns'] ?? []) - 1) }}">Totals</td>
                        <td class="px-4 py-3">{{ $totalAds }}</td>
                    </tr>
                </tbody>
            </table>
        </section>
        <aside class="space-y-6">
            <section class="rounded-2xl border bg-white dark:bg-slate-900 p-5">
                <h3 class="font-semibold mb-2">AI summary</h3>
                <p class="text-sm text-slate-600 dark:text-slate-300">{{ $payload['summary'] ?? '' }}</p>
            </section>
            <section class="rounded-2xl border bg-slate-900 text-slate-100 p-5">
                <h3 class="font-semibold mb-2">GraphQL</h3>
                <pre class="text-xs overflow-auto">{{ $report->graphql_query }}</pre>
            </section>
        </aside>
    </div>
</div>
<script>
new Chart(document.getElementById('priceChart'), {
    type: 'bar',
    data: { labels: @json($chartLabels), datasets: [{ label: 'Price (M PKR)', data: @json($chartPrices), backgroundColor: '#6366f1', borderRadius: 8 }] },
    options: { scales: { y: { title: { display: true, text: 'Price (M PKR)' }, beginAtZero: true } } }
});
</script>
@endsection