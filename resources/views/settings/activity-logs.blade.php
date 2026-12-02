@extends('layouts.app')

@section('title', 'Audit & Activity Logs - Uptoware Technologies')

@section('content')
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Activity &amp; Audit Log</h1>
        <p class="text-xs text-slate-500 mt-1">Tracks logins, clinical edits, invoice updates, settings changes, and backups.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
                <tr>
                    <th class="px-4 py-3 font-bold">Time</th>
                    <th class="px-4 py-3 font-bold">User</th>
                    <th class="px-4 py-3 font-bold">Action</th>
                    <th class="px-4 py-3 font-bold">Description</th>
                    <th class="px-4 py-3 font-bold">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $log->user?->name ?? 'System' }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold">{{ $log->action }}</span></td>
                        <td class="px-4 py-3 text-slate-700">{{ $log->description }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No activity logs recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $logs->links() }}</div>
</div>
@endsection
