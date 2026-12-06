@extends('workbench::demo.layout')
@section('title','Schedules')
@section('content')
@foreach($schedules as $s)
<div class="rounded-2xl border bg-white dark:bg-slate-900 p-6 mb-4">
<h2 class="font-semibold text-lg">{{ $s->report?->title ?? 'Scheduled report' }}</h2>
<p class="text-sm text-slate-500">{{ ucfirst($s->frequency) }} · {{ $s->time }} {{ $s->timezone }} · {{ implode(', ', $s->recipients ?? []) }}</p>
<p class="text-sm mt-2">Next run: {{ $s->next_run_at }}</p>
</div>
@endforeach
@endsection