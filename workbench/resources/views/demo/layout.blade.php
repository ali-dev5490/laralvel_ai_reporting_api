<!DOCTYPE html>
<html lang="en" class="{{ ($dark ?? false) ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title') · Laravel AI Reports</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' }</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 min-h-screen">
<header class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 sticky top-0 z-20">
    <div class="max-w-7xl mx-auto px-8 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-500 text-white grid place-items-center font-bold shadow-lg shadow-indigo-600/20">AI</div>
            <div>
                <div class="font-semibold text-lg leading-tight">Laravel AI Reports</div>
                <div class="text-xs text-slate-500 dark:text-slate-400">Workbench demo · live package API · fake AI driver</div>
            </div>
        </div>
        <nav class="flex flex-wrap gap-1 text-sm">
            @foreach(['/' => 'Ask', '/schema' => 'Schema', '/rules' => 'Rules', '/schedules' => 'Schedules', '/security' => 'Security', '/email' => 'Email'] as $path => $label)
                <a href="{{ $path }}" class="px-3 py-2 rounded-lg {{ request()->is(ltrim($path,'/') ?: '/') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-100 dark:hover:bg-slate-800' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</header>
<main class="max-w-7xl mx-auto px-8 py-8">@yield('content')</main>
</body>
</html>