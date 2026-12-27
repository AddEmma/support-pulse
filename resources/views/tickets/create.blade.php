@extends('layouts.app')

@section('title', 'New Ticket')
@section('header', 'Create Support Ticket')

@section('content')
    <div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6">
        <form method="POST" action="{{ route('tickets.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Subject</label>
                <input name="subject" required value="{{ old('subject') }}" placeholder="e.g., Webhook returns 401 invalid signature"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Customer Name</label>
                    <input name="customer_name" required value="{{ old('customer_name') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Customer Email</label>
                    <input name="customer_email" type="email" required value="{{ old('customer_email') }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Channel</label>
                    <select name="channel" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach (['email', 'telegram', 'api', 'webhook'] as $ch)
                            <option value="{{ $ch }}" @selected(old('channel') === $ch)>{{ ucfirst($ch) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Priority</label>
                    <select name="priority" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected(old('priority', 'medium') === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tier</label>
                    <select name="tier" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach ($tiers as $t)
                            <option value="{{ $t->value }}" @selected(old('tier', 'l1') === $t->value)>{{ $t->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Issue Details</label>
                <textarea name="body" rows="6" required placeholder="Describe the API error, status code, or customer question..."
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('body') }}</textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="run_triage" value="1" checked class="rounded border-slate-300 text-indigo-600">
                Run AI triage immediately after creation
            </label>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 cursor-pointer">
                    Create Ticket
                </button>
                <a href="{{ route('tickets.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Cancel</a>
            </div>
        </form>
    </div>
@endsection
