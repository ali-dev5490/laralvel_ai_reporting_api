@extends('workbench::demo.layout')

@section('title', 'Protected data')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <section class="lg:col-span-2 rounded-2xl border bg-white dark:bg-slate-900 p-6 shadow-sm">
        <h2 class="text-xl font-semibold mb-1">Report output sanitization</h2>
        <p class="text-sm text-slate-500 mb-4">Values below were passed through <code>ProtectedDataPolicy::filterOutputValue()</code> (live package).</p>
        <table class="w-full text-sm border rounded-xl overflow-hidden">
            <thead class="bg-slate-100 dark:bg-slate-800 text-left">
                <tr><th class="px-4 py-3">Field</th><th class="px-4 py-3">Raw (never shown to clients)</th><th class="px-4 py-3">Client-safe output</th></tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                <tr class="border-t">
                    <td class="px-4 py-3 font-medium">{{ $row['field'] }}</td>
                    <td class="px-4 py-3 font-mono text-xs text-rose-600 line-through break-all">{{ \Illuminate\Support\Str::limit($row['raw'], 40) }}</td>
                    <td class="px-4 py-3"><span class="inline-flex items-center rounded-full bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200 px-3 py-1 text-xs font-semibold">{{ $row['safe'] }}</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </section>
    <aside class="space-y-6">
        <section class="rounded-2xl border bg-white dark:bg-slate-900 p-5">
            <h3 class="font-semibold mb-3">Protected categories</h3>
            <ul class="text-sm space-y-2 text-slate-600 dark:text-slate-300">
                <li>Passwords & bcrypt/argon hashes</li>
                <li>Laravel encrypted payloads</li>
                <li>API tokens / secrets / OTP / 2FA</li>
                <li>Card / CVV / IBAN / Luhn numbers</li>
                <li>CNIC / SSN / passport / national ID</li>
                <li>sessions, tokens, oauth_*, failed_jobs</li>
            </ul>
        </section>
        <section class="rounded-2xl border border-rose-200 dark:border-rose-900 bg-rose-50/60 dark:bg-rose-950/30 p-5">
            <h3 class="font-semibold mb-3">3 enforcement layers</h3>
            <ol class="text-sm space-y-2 list-decimal list-inside">
                <li><strong>Schema scan</strong> — columns/tables excluded</li>
                <li><strong>Query guard</strong> — GraphQL blocked</li>
                <li><strong>Output filter</strong> — value redaction</li>
            </ol>
        </section>
        <section class="rounded-2xl border bg-slate-900 text-slate-100 p-5">
            <h3 class="font-semibold mb-2 text-rose-300">Blocked attempt log</h3>
            @forelse($logs as $log)
                <div class="text-xs font-mono bg-black/40 rounded-lg p-3">
                    [{{ $log->created_at }}] {{ $log->action }} — {{ json_encode($log->context) }}
                </div>
            @empty
                <p class="text-xs text-slate-400">No entries yet.</p>
            @endforelse
        </section>
    </aside>
</div>
@endsection