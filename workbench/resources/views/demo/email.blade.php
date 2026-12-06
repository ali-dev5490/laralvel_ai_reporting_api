@extends('workbench::demo.layout')
@section('title','Email preview')
@section('content')
<div class="max-w-2xl mx-auto rounded-2xl border overflow-hidden shadow-xl bg-white dark:bg-slate-900">
<div class="bg-indigo-600 text-white p-6"><h2 class="text-xl font-semibold">{{ $report->title }}</h2><p class="text-indigo-100 text-sm">{{ count($payload['rows'] ?? []) }} rows attached</p></div>
<div class="p-6 text-sm">Top rows preview + signed CSV download link (package Mailable).</div>
</div>
@endsection