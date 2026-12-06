@extends('workbench::demo.layout')
@section('title','Admin rules')
@section('content')
<table class="w-full text-sm border rounded-2xl overflow-hidden bg-white dark:bg-slate-900">
<thead class="bg-slate-100 dark:bg-slate-800 text-left"><tr><th class="p-3">Type</th><th>Target</th><th>Role</th><th>Status</th></tr></thead>
<tbody>
@foreach($rules as $rule)
<tr class="border-t"><td class="p-3">{{ $rule->type }}</td><td>{{ $rule->target }}</td><td>{{ $rule->role ?? '—' }}</td><td>{{ $rule->active ? 'Active' : 'Off' }}</td></tr>
@endforeach
</tbody></table>
@endsection