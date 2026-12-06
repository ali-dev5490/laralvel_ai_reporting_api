@extends('workbench::demo.layout')
@section('title', $def['title'])
@section('content')
@php($chart = $payload['chart'] ?? [])
<section class="rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 p-6 shadow-sm mb-6">
  <p class="text-xs uppercase tracking-wide text-indigo-500 font-semibold">Natural language prompt</p>
  <p class="text-lg font-medium mt-1">"{{ $def['prompt'] }}"</p>
  <p class="text-xs text-emerald-600 mt-2">Generated via AiReportService + Fake AI driver + GraphQL executor</p>
</section>
<div class="grid xl:grid-cols-3 gap-6">
  <section class="xl:col-span-2 rounded-2xl border bg-white dark:bg-slate-900 p-6 shadow-sm min-h-[520px]">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="text-2xl font-semibold">{{ $payload['title'] }}</h2>
        <p class="text-sm text-slate-500">{{ $payload['meta']['row_count'] ?? 0 }} rows · {{ round($payload['meta']['duration_ms'] ?? 0) }} ms</p>
      </div>
      <span class="text-xs rounded-full bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-200 px-3 py-1">{{ $chart['type'] ?? 'table' }}</span>
    </div>
    @if(($chart['type'] ?? '') === 'kpi')
      <div class="grid md:grid-cols-3 gap-4 mb-6">
        @foreach(($chart['kpis'] ?? []) as $kpi)
        <div class="rounded-2xl border p-4 bg-slate-50 dark:bg-slate-950">
          <p class="text-xs text-slate-500">{{ $kpi['label'] }}</p>
          <p class="text-2xl font-bold mt-1">{{ number_format($payload['totals']['row_count'] ?? 0) }}</p>
          <p class="text-xs mt-2 {{ ($kpi['delta'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ ($kpi['delta'] ?? 0) >= 0 ? '+' : '' }}{{ $kpi['delta'] }}% vs prior</p>
        </div>
        @endforeach
      </div>
    @endif
    <canvas id="chartCanvas" class="max-h-[320px] mb-4"></canvas>
    <div class="overflow-auto rounded-xl border">
      <table class="w-full text-sm">
        <thead class="bg-slate-100 dark:bg-slate-800 text-left"><tr>@foreach($payload['columns'] ?? [] as $c)<th class="px-3 py-2">{{ $c['label'] ?? $c['key'] }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach(array_slice($payload['rows'] ?? [], 0, 12) as $row)
          <tr class="border-t">@foreach($payload['columns'] ?? [] as $c)<td class="px-3 py-2">{{ data_get($row, $c['key']) }}</td>@endforeach</tr>
          @endforeach
          <tr class="border-t font-semibold bg-indigo-50/70 dark:bg-indigo-950/30"><td class="px-3 py-2" colspan="{{ max(1,count($payload['columns'] ?? [])-1) }}">Totals</td><td class="px-3 py-2">{{ $payload['totals']['row_count'] ?? 0 }}</td></tr>
        </tbody>
      </table>
    </div>
    <div class="mt-4 flex gap-2"><span class="px-3 py-1 rounded-lg border text-xs">CSV</span><span class="px-3 py-1 rounded-lg border text-xs">Excel</span><span class="px-3 py-1 rounded-lg border text-xs">PDF</span></div>
  </section>
  <aside class="space-y-4">
    <section class="rounded-2xl border p-5 bg-white dark:bg-slate-900"><h3 class="font-semibold mb-2">AI summary</h3><p class="text-sm text-slate-600 dark:text-slate-300">{{ $payload['summary'] }}</p></section>
    <section class="rounded-2xl border p-5 bg-slate-900 text-slate-100"><h3 class="font-semibold mb-2 text-indigo-200">GraphQL</h3><pre class="text-xs overflow-auto">{{ $report->graphql_query }}</pre></section>
  </aside>
</div>
<script>
const chartType = @json($chart['type'] ?? 'table');
const rows = @json(array_slice($payload['rows'] ?? [], 0, 20));
const xKey = @json($chart['x'] ?? ($payload['columns'][0]['key'] ?? 'id'));
const yKey = @json($chart['y'] ?? ($payload['columns'][1]['key'] ?? 'total'));
const labels = rows.map(r => r[xKey] ?? r[Object.keys(r)[0]]);
const values = rows.map(r => Number(r[yKey] ?? r.total ?? r.count ?? r.line_total ?? r.discount_amount ?? r.value ?? 0));
const mapType = {line:'line',multi_line:'line',area:'line',bar:'bar',stacked_bar:'bar',grouped_bar:'bar',donut:'doughnut',pie:'pie',combo:'bar',table:'bar',kpi:'bar',heatmap:'bar',funnel:'bar'}[chartType] || 'bar';
if (document.getElementById('chartCanvas')) {
  new Chart(document.getElementById('chartCanvas'), {
    type: mapType,
    data: { labels, datasets: [{ label: yKey, data: values, backgroundColor: '#6366f1', borderColor:'#4f46e5', fill: chartType==='area', tension:.35, borderRadius:8 }] },
    options: { plugins:{legend:{display:['donut','pie','multi_line','combo'].includes(chartType)}}, scales: chartType==='donut'||chartType==='pie'?{}:{ y: { beginAtZero:true, title:{display:true,text:yKey} } } }
  });
}
</script>
@endsection
