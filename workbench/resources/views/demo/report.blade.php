@extends('workbench::demo.layout')
@section('title', $def['title'])
@section('content')
@php($chart = $payload['chart'] ?? [])
@php($kpi = $payload['totals']['kpi'] ?? [])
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
    @if(!empty($chart['kpis'] ?? []))
      <div class="grid md:grid-cols-{{ min(4, max(1, count($chart['kpis'] ?? []))) }} gap-4 mb-6">
        @foreach(($chart['kpis'] ?? []) as $kpiDef)
        @php($key = $kpiDef['key'] ?? 'revenue')
        @php($val = $kpi[$key] ?? ($payload['totals'][$key] ?? 0))
        @php($fmt = $kpiDef['format'] ?? 'number')
        <div class="rounded-2xl border p-4 bg-slate-50 dark:bg-slate-950">
          <p class="text-xs text-slate-500">{{ $kpiDef['label'] }}</p>
          <p class="text-2xl font-bold mt-1">
            @if($fmt === 'currency') ₨{{ number_format((float)$val) }}
            @elseif($fmt === 'percent') {{ number_format((float)$val, 1) }}%
            @elseif($fmt === 'stars') {{ number_format((float)$val, 1) }} ★
            @else {{ number_format((float)$val) }}
            @endif
          </p>
          <p class="text-xs mt-2 {{ ($kpiDef['delta'] ?? 0) >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ ($kpiDef['delta'] ?? 0) >= 0 ? '+' : '' }}{{ $kpiDef['delta'] ?? 0 }}% vs prior</p>
        </div>
        @endforeach
      </div>
    @endif
    @if(in_array($chart['type'] ?? '', ['heatmap']) && ($chart['heatmap']['mode'] ?? '') === 'cohort')
      <div class="overflow-auto mb-4 rounded-xl border" id="cohortGrid"></div>
    @elseif(($chart['type'] ?? '') === 'heatmap')
      <div class="overflow-auto mb-4 rounded-xl border" id="heatmapGrid"></div>
    @elseif(($chart['type'] ?? '') === 'funnel')
      <div class="space-y-2 mb-4" id="funnelWrap"></div>
    @else
      <canvas id="chartCanvas" class="max-h-[360px] mb-4"></canvas>
    @endif
    <div class="overflow-auto rounded-xl border">
      <table class="w-full text-sm">
        <thead class="bg-slate-100 dark:bg-slate-800 text-left"><tr>@foreach($payload['columns'] ?? [] as $c)<th class="px-3 py-2">{{ $c['label'] ?? $c['key'] }}</th>@endforeach</tr></thead>
        <tbody>
          @foreach(array_slice($payload['rows'] ?? [], 0, 12) as $row)
          <tr class="border-t">@foreach($payload['columns'] ?? [] as $c)
            @php($cell = data_get($row, $c['key']))
            <td class="px-3 py-2">
              @if(in_array($c['key'], ['revenue','total','line_total','discount_amount','stock_value','aov','lifetime_value'], true) && is_numeric($cell))
                ₨{{ number_format((float) $cell) }}
              @elseif($c['key'] === 'review_count' && is_numeric($cell))
                {{ number_format((int) $cell) }}
              @elseif($c['key'] === 'retention_pct')
                {{ $cell }}%
              @else
                {{ $cell }}
              @endif
            </td>
          @endforeach</tr>
          @endforeach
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
const palette = ['#6366f1','#14b8a6','#f59e0b','#ef4444','#8b5cf6','#06b6d4','#ec4899','#84cc16','#f97316','#22d3ee'];
const chartType = @json($chart['type'] ?? 'table');
const rows = @json(array_slice($payload['rows'] ?? [], 0, 60));
const chart = @json($chart);
const isDark = document.documentElement.classList.contains('dark');
const grid = isDark ? 'rgba(148,163,184,.15)' : 'rgba(100,116,139,.2)';
const tick = isDark ? '#cbd5e1' : '#475569';
const fmtMoney = (n) => '₨' + Number(n).toLocaleString('en-PK');
const labelMap = {revenue:'Revenue',order_count:'Orders',refunds:'Refunds',completed:'Completed',processing:'Processing',refunded:'Refunded',quantity:'On hand',reorder_level:'Reorder at',lifetime_value:'LTV',review_count:'Reviews'};
const ratingColors = ['#ef4444','#f97316','#eab308','#84cc16','#22c55e'];
const labelField = chart.x || chart.dimensions?.[0] || 'month_label';
const displayRows = chartType === 'horizontal_bar' ? [...rows].reverse() : rows;
const xKey = labelField;
const yKey = chart.y || chart.metrics?.[0] || 'total';
const moneyKeys = ['revenue','line_total','discount_amount','stock_value','total'];
const labelFor = (r, i) => r[labelField] ?? r.product_name ?? r.customer_name ?? r.rating_label ?? r.month_label ?? String(i);

if (chartType === 'heatmap' && chart.heatmap?.mode === 'cohort') {
  const xs = [...new Set(rows.map(r => r.month_offset))].sort((a,b)=>a-b);
  const ys = [...new Set(rows.map(r => r.cohort_month))].sort();
  const lookup = Object.fromEntries(rows.map(r => [`${r.cohort_month}|${r.month_offset}`, r.retention_pct]));
  let html = '<table class="text-xs w-full"><thead><tr><th class="p-2">Cohort</th>' + xs.map(x => `<th class="p-2">M+${x}</th>`).join('') + '</tr></thead><tbody>';
  ys.forEach(y => {
    html += `<tr><td class="p-2 font-medium">${y}</td>`;
    xs.forEach(x => {
      const v = lookup[`${y}|${x}`] ?? 0;
      const alpha = Math.min(1, v/100);
      html += `<td class="p-2 text-center" style="background:rgba(99,102,241,${alpha})">${v}%</td>`;
    });
    html += '</tr>';
  });
  document.getElementById('cohortGrid').innerHTML = html + '</tbody></table>';
} else if (chartType === 'heatmap') {
  const xs = [...new Set(rows.map(r => r[chart.heatmap?.x || 'hour_bucket']))].sort();
  const ys = [...new Set(rows.map(r => r[chart.heatmap?.y || 'weekday']))];
  const field = chart.heatmap?.value || 'count';
  const max = Math.max(...rows.map(r => Number(r[field] || 0)), 1);
  const lookup = Object.fromEntries(rows.map(r => [`${r[chart.heatmap?.y]}|${r[chart.heatmap?.x]}`, Number(r[field] || 0)]));
  let html = '<table class="text-xs w-full"><thead><tr><th class="p-2">Day</th>' + xs.map(x => `<th class="p-2">${x}</th>`).join('') + '</tr></thead><tbody>';
  ys.forEach(y => {
    html += `<tr><td class="p-2 font-medium">${y}</td>`;
    xs.forEach(x => {
      const v = lookup[`${y}|${x}`] ?? 0;
      const alpha = v / max;
      html += `<td class="p-2 text-center" style="background:rgba(20,184,166,${alpha})">${v}</td>`;
    });
    html += '</tr>';
  });
  document.getElementById('heatmapGrid').innerHTML = html + '</tbody></table>';
} else if (chartType === 'funnel') {
  const wrap = document.getElementById('funnelWrap');
  const max = Math.max(...rows.map(r => r.count || 0), 1);
  rows.forEach((r, i) => {
    const pct = Math.max(8, (r.count / max) * 100);
    wrap.innerHTML += `<div><div class="flex justify-between text-xs mb-1"><span class="capitalize">${r.funnel_step}</span><span>${Number(r.count).toLocaleString()} · ${r.conversion_pct ?? 100}%</span></div><div class="h-8 rounded-lg" style="width:${pct}%;background:${palette[i % palette.length]}"></div></div>`;
  });
} else if (document.getElementById('chartCanvas')) {
  const canvas = document.getElementById('chartCanvas');
  let labels = displayRows.map(labelFor);
  const rowSource = displayRows;
  if (chartType === 'multi_line' && displayRows[0]?.month_label) {
    labels = displayRows.map(r => r.month_label);
  } else if (chartType === 'grouped_bar' && displayRows[0]?.product_name) {
    labels = displayRows.map(r => r.product_name);
  } else if (chartType === 'horizontal_bar' && displayRows[0]?.customer_name) {
    labels = displayRows.map(r => r.customer_name);
  } else if (chart.rating_scale) {
    labels = chart.labels?.length ? chart.labels : displayRows.map(r => r.rating_label || `${r.rating}-star`);
  }
  if (chart.labels?.length && ['multi_line','grouped_bar','horizontal_bar','bar'].includes(chartType)) {
    labels = chartType === 'horizontal_bar' ? [...chart.labels].reverse() : chart.labels;
  }
  let datasets = [];
  const mapType = {line:'line',multi_line:'line',area:'line',bar:'bar',stacked_bar:'bar',grouped_bar:'bar',horizontal_bar:'bar',donut:'doughnut',pie:'pie',combo:'bar',table:'bar',kpi:'line'}[chartType] || 'bar';
  const seriesList = chart.series_metrics || chart.series || chart.metrics || [];
  if ((chartType === 'multi_line' || chartType === 'stacked_bar' || chartType === 'grouped_bar') && seriesList.length) {
    seriesList.forEach((s, i) => {
      const color = palette[i % palette.length];
      const qtyColors = chart.inventory_critical && s === 'quantity'
        ? rowSource.map(r => r.is_critical ? '#ef4444' : palette[2])
        : undefined;
      const reorderColors = chart.inventory_critical && s === 'reorder_level'
        ? rowSource.map(() => '#94a3b8')
        : undefined;
      datasets.push({
        label: labelMap[s] || s,
        data: rowSource.map(r => Number(r[s] || 0)),
        borderColor: color,
        backgroundColor: qtyColors || reorderColors || (chartType === 'stacked_bar' ? color : color + (chartType === 'grouped_bar' ? 'cc' : '33')),
        tension: .35,
        fill: false,
        stack: chartType === 'stacked_bar' ? 'stack' : undefined,
        borderRadius: chartType === 'stacked_bar' || chartType === 'grouped_bar' ? 6 : 0,
        borderWidth: chartType === 'multi_line' ? (chart.dual_axis && i === 1 ? 3 : 2.5) : 1,
        pointRadius: chartType === 'multi_line' ? (chart.dual_axis && i === 1 ? 4 : 0) : undefined,
        yAxisID: chartType === 'multi_line' && chart.dual_axis && i === 1 ? 'y1' : 'y',
      });
    });
  } else if (chartType === 'horizontal_bar') {
    datasets.push({
      label: labelMap[yKey] || 'LTV',
      data: rowSource.map(r => Number(r[yKey] || 0)),
      backgroundColor: rowSource.map((_, i) => palette[i % palette.length] + 'dd'),
      borderRadius: 6,
    });
  } else if (chartType === 'combo') {
    datasets.push({ type: 'bar', label: 'Revenue', data: rows.map(r => Number(r[chart.y] || 0)), backgroundColor: palette[0] + 'cc', borderRadius: 8, yAxisID: 'y' });
    datasets.push({ type: 'line', label: 'Orders', data: rows.map(r => Number(r[chart.secondary_axis] || 0)), borderColor: palette[1], backgroundColor: palette[1] + '55', tension: .35, fill: false, yAxisID: 'y1' });
  } else if (chartType === 'kpi' && rows.some(r => r.order_count != null)) {
    const sec = chart.secondary_axis || 'order_count';
    datasets.push({
      type: 'line',
      label: labelMap[chart.y] || 'Revenue',
      data: rows.map(r => Number(r[chart.y] || r.revenue || 0)),
      borderColor: palette[0],
      backgroundColor: palette[0] + '22',
      fill: true,
      tension: .35,
      borderWidth: 2.5,
      pointRadius: 0,
      yAxisID: 'y',
    });
    datasets.push({
      type: 'line',
      label: labelMap[sec] || 'Orders',
      data: rows.map(r => Number(r[sec] || 0)),
      borderColor: palette[1],
      backgroundColor: 'transparent',
      borderDash: [6, 4],
      tension: .35,
      borderWidth: 2,
      pointRadius: 2,
      fill: false,
      yAxisID: 'y1',
    });
  } else if (chartType === 'donut' || chartType === 'pie') {
    datasets.push({ data: rows.map(r => Number(r[yKey] || r.count || r.line_total || r.revenue || 0)), backgroundColor: rows.map((_, i) => palette[i % palette.length]), borderWidth: 0 });
  } else if (chartType === 'bar' && chart.rating_scale) {
    datasets.push({
      label: 'Reviews',
      data: rowSource.map(r => Number(r[yKey] || r.review_count || 0)),
      backgroundColor: rowSource.map((r, i) => ratingColors[i % ratingColors.length]),
      borderRadius: 8,
    });
  } else {
    const color = palette[0];
    datasets.push({
      label: labelMap[yKey] || yKey,
      data: rows.map(r => Number(r[yKey] || r.revenue || r.count || r.line_total || 0)),
      backgroundColor: chartType === 'line' ? color + '22' : rows.map((_, i) => palette[i % palette.length] + (chartType === 'area' ? 'aa' : 'dd')),
      borderColor: chartType === 'bar' ? 'transparent' : color,
      fill: chartType === 'area' || chartType === 'line' || chartType === 'kpi',
      tension: .35,
      borderRadius: chartType === 'bar' ? 8 : 0,
      borderWidth: chartType === 'line' || chartType === 'area' ? 2.5 : 1,
    });
  }

  const refundMax = Math.max(...rowSource.map(r => Number(r.refunds || 0)), 1);
  const chartInstance = new Chart(canvas, {
    type: chartType === 'combo' ? 'bar' : mapType,
    data: { labels, datasets },
    options: {
      indexAxis: chartType === 'horizontal_bar' ? 'y' : 'x',
      responsive: true,
      maintainAspectRatio: true,
      interaction: { mode: 'index', intersect: false },
      plugins: {
        legend: { display: ['donut','pie','multi_line','combo','stacked_bar','grouped_bar','kpi','horizontal_bar'].includes(chartType) || (chartType === 'grouped_bar' && chart.inventory_critical), labels: { color: tick, usePointStyle: true, padding: 16 } },
        tooltip: { callbacks: { label: (ctx) => {
          const key = ctx.dataset.label?.toLowerCase() || '';
          const v = ctx.parsed.y ?? ctx.parsed;
          return (moneyKeys.some(k => key.includes(k)) || moneyKeys.includes(ctx.dataset.label)) ? `${ctx.dataset.label}: ${fmtMoney(v)}` : `${ctx.dataset.label}: ${Number(v).toLocaleString()}`;
        }}},
      },
      scales: chartType === 'donut' || chartType === 'pie' ? {} : {
        x: {
          type: chartType === 'horizontal_bar' ? 'linear' : 'category',
          ticks: { color: tick, maxRotation: chartType === 'horizontal_bar' ? 0 : 45, callback: chartType === 'horizontal_bar' ? v => moneyKeys.includes(yKey) ? fmtMoney(v) : Number(v).toLocaleString() : undefined },
          grid: { color: grid },
          beginAtZero: chartType === 'horizontal_bar',
        },
        y: {
          type: chartType === 'horizontal_bar' ? 'category' : 'linear',
          beginAtZero: chartType !== 'horizontal_bar',
          ticks: { color: tick, callback: chartType === 'horizontal_bar' ? undefined : v => (moneyKeys.includes(yKey) && chartType !== 'grouped_bar') ? fmtMoney(v) : Number(v).toLocaleString() },
          grid: { color: grid },
        },
        ...((chartType === 'combo' || (chartType === 'kpi' && rows.some(r => r.order_count != null)) || (chartType === 'multi_line' && chart.dual_axis)) ? { y1: { position: 'right', beginAtZero: true, suggestedMax: chartType === 'multi_line' ? refundMax * 1.2 : undefined, ticks: { color: tick, callback: v => Number(v).toLocaleString() }, grid: { drawOnChartArea: false } } } : {}),
      },
    },
  });

  if (chartType === 'area' || chartType === 'line' || chartType === 'kpi') {
    const ctx = canvas.getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 260);
    grad.addColorStop(0, palette[0] + '55');
    grad.addColorStop(1, palette[0] + '05');
    if (chartInstance.data.datasets[0]) {
      chartInstance.data.datasets[0].backgroundColor = grad;
      chartInstance.update();
    }
  }
}
</script>
@endsection