<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — SupportPulse</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex items-center justify-center p-6 font-sans antialiased">
<div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
    <div class="flex items-center gap-3 mb-6">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold">SP</span>
        <div>
            <h1 class="text-xl font-bold text-slate-900">SupportPulse</h1>
            <p class="text-xs text-slate-500">API & Webhook Support Triage Hub</p>
        </div>
    </div>

    <div class="mb-6 rounded-xl bg-indigo-50 border border-indigo-100 p-4 text-xs text-indigo-900">
        <div class="font-semibold mb-1">Demo Engineer Account</div>
        <div>Email: <code class="font-mono font-semibold">demo@supportpulse.dev</code></div>
        <div>Password: <code class="font-mono font-semibold">password</code></div>
        <button type="button"
                onclick="document.getElementById('email').value='demo@supportpulse.dev';document.getElementById('password').value='password';"
                class="mt-2 inline-flex text-indigo-700 font-semibold hover:underline cursor-pointer">
            Fill demo credentials →
        </button>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" name="email" type="email" required value="{{ old('email') }}"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" name="password" type="password" required
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20">
        </div>

        <label class="flex items-center gap-2 text-xs text-slate-600">
            <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
            Keep me signed in
        </label>

        <button type="submit"
                class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition cursor-pointer">
            Sign in to SupportPulse
        </button>
    </form>
</div>
</body>
</html>
