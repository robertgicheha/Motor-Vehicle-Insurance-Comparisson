<x-app-layout>
<div class="space-y-6 pt-10 fade-in">

    <div class="rounded-2xl bg-micblue px-6 py-7 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-400">System Logs</p>
                <h1 class="mt-0.5 text-xl font-bold text-white">Error Logs</h1>
                <p class="mt-0.5 text-xs text-slate-400">Application errors recorded in the server log, newest first</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.audit.index') }}" class="inline-flex items-center px-3 py-2 text-xs font-medium rounded-lg border border-white/20 text-white/80 hover:bg-white/10">Audit Logs</a>
                <a href="{{ route('admin.audit.activity') }}" class="inline-flex items-center px-3 py-2 text-xs font-medium rounded-lg border border-white/20 text-white/80 hover:bg-white/10">Activity Logs</a>
            </div>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <select name="level" class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                    <option value="">Error and above</option>
                    @foreach(['all' => 'All levels', 'warning' => 'Warning', 'error' => 'Error', 'critical' => 'Critical'] as $v => $l)
                        <option value="{{ $v }}" @selected(strtolower((string) request('level')) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search message…" class="px-3 py-1.5 text-xs rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-200">
                <button type="submit" class="px-3 py-1.5 text-xs bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">Filter</button>
            </form>
            <x-export-toolbar dataset="error-logs" />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/40">
                        <th class="px-5 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Date</th>
                        <th class="px-5 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Level</th>
                        <th class="px-5 py-2.5 text-left font-semibold text-gray-400 uppercase tracking-wider text-[10px]">Message</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($logs as $e)
                        <tr>
                            <td class="px-5 py-2.5 whitespace-nowrap text-gray-500 dark:text-gray-400">{{ $e['date'] }}</td>
                            <td class="px-5 py-2.5">
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-medium {{ in_array($e['level'], ['ERROR','CRITICAL','ALERT','EMERGENCY']) ? 'bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-yellow-50 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400' }}">{{ $e['level'] }}</span>
                            </td>
                            <td class="px-5 py-2.5 text-gray-700 dark:text-gray-200 break-words">{{ $e['message'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-5 py-10 text-center text-gray-400">No errors recorded for the selected filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700">{{ $logs->links() }}</div>
    </div>
</div>
</x-app-layout>
