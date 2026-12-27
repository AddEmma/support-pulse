<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SupportPulse') — API & Webhook Support Triage Hub</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-900">
<div class="min-h-full flex flex-col lg:flex-row">
    {{-- Sidebar --}}
    <aside class="w-full lg:w-64 lg:fixed lg:inset-y-0 bg-slate-900 text-slate-100 flex flex-col shrink-0">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-500 text-white font-bold text-sm">SP</span>
                <div>
                    <div class="font-semibold text-sm tracking-tight leading-none">SupportPulse</div>
                    <div class="text-[11px] text-slate-400 mt-1">API & Webhook Triage</div>
                </div>
            </a>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 flex lg:flex-col overflow-x-auto lg:overflow-visible">
            @php
                $nav = [
                    ['label' => 'Overview', 'route' => 'dashboard', 'pattern' => 'dashboard'],
                    ['label' => 'Tickets', 'route' => 'tickets.index', 'pattern' => 'tickets.*'],
                    ['label' => 'Webhooks', 'route' => 'webhooks.index', 'pattern' => 'webhooks.*'],
                    ['label' => 'API Docs', 'route' => 'api-docs', 'pattern' => 'api-docs'],
                ];
            @endphp

            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['pattern']); @endphp
                <a href="{{ route($item['route']) }}"
                   class="whitespace-nowrap flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition {{ $active ? 'bg-indigo-600 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="hidden lg:block px-4 py-4 border-t border-slate-800 text-xs text-slate-400">
            <div class="font-medium text-slate-200 truncate">{{ auth()->user()?->name }}</div>
            <div class="truncate mt-0.5">{{ auth()->user()?->email }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="w-full text-left text-slate-300 hover:text-white font-medium cursor-pointer">
                    Sign out →
                </button>
            </form>
        </div>
    </aside>

    {{-- Main content --}}
    <div class="flex-1 lg:pl-64 flex flex-col min-w-0">
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-4">
            <h1 class="text-lg font-semibold text-slate-900 truncate">@yield('header', 'Overview')</h1>
            <div class="flex items-center gap-3">
                <a href="{{ route('tickets.create') }}"
                   class="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-indigo-500 transition">
                    + New Ticket
                </a>
            </div>
        </header>

        <main class="flex-1 px-6 py-6 max-w-7xl w-full mx-auto">
            @if (session('status'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
