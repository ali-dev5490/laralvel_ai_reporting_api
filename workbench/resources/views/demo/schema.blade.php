@extends('workbench::demo.layout')
@section('title','Schema')
@section('content')
<div class="grid md:grid-cols-2 gap-6">
@foreach($map->tables as $table)
    <div class="rounded-2xl border bg-white dark:bg-slate-900 p-5">
        <h2 class="font-semibold text-lg">{{ $table->name }}</h2>
        <p class="text-xs text-slate-500 mb-2">{{ count($table->columns) }} columns · {{ count($table->relations) }} relations</p>
        <ul class="text-sm text-slate-600 dark:text-slate-300 space-y-1">
            @foreach(array_keys($table->columns) as $c)<li>{{ $c }}</li>@endforeach
        </ul>
    </div>
@endforeach
</div>
<pre class="mt-6 text-xs bg-slate-900 text-green-200 p-4 rounded-2xl overflow-auto">{{ $sdl }}</pre>
@endsection