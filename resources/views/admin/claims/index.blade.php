<x-app-layout>
<div class="space-y-6 pt-10 fade-in">
    <div class="rounded-2xl bg-micblue px-6 py-7 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-400">Claims Management</p>
                <h1 class="mt-0.5 text-xl font-bold text-white">All Claims</h1>
                <p class="mt-0.5 text-xs text-slate-400">Manage and review all insurance claims</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.claims.email-logs') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium border border-white/20 text-white/80 rounded-lg hover:bg-white/10 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    Email Logs
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-7 gap-3">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Total</p>
            <p class="text-lg font-bold text-gray-800 dark:text-white mt-1">{{ $stats['total'] }}</p>
        </div>
        @php
            $statusStyles = [
                \App\Models\Claim::STATUS_REPORTED => 'text-gray-600 dark:text-gray-400',
                \App\Models\Claim::STATUS_ACKNOWLEDGED => 'text-blue-600 dark:text-blue-400',
                \App\Models\Claim::STATUS_UNDER_REVIEW => 'text-amber-600 dark:text-amber-400',
                \App\Models\Claim::STATUS_APPROVED => 'text-emerald-600 dark:text-emerald-400',
                \App\Models\Claim::STATUS_SETTLED => 'text-green-600 dark:text-green-400',
                \App\Models\Claim::STATUS_DECLINED => 'text-red-600 dark:text-red-400',
            ];
        @endphp
        @foreach(\App\Models\Claim::statuses() as $value => $label)
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">{{ $label }}</p>
                <p class="text-lg font-bold mt-1 {{ $statusStyles[$value] ?? 'text-gray-600 dark:text-gray-400' }}">{{ $stats[$value] ?? 0 }}</p>
            </div>
        @endforeach
    </div>

    {{-- Import underwriter claim report (Excel / CSV) --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-xs font-semibold text-gray-800 dark:text-white">Import Claim Updates</h2>
            <p class="text-[10px] text-gray-400 mt-0.5">Upload the underwriter's Excel or CSV report to acknowledge claims and update their status</p>
        </div>
        <div class="p-5 space-y-3">
            <form method="POST" action="{{ route('admin.claims.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
                @csrf
                <input type="file" name="file" required accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                       class="block w-full sm:max-w-md text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:px-3 file:py-2 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-600 dark:file:bg-blue-900/30 dark:file:text-blue-400 hover:file:bg-blue-100">
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold bg-blue-600 hover:bg-blue-500 text-white rounded-lg transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/></svg>
                    Import Report
                </button>
            </form>
            <p class="text-[10px] text-gray-400">
                Recognised columns (first row = headers, any order):
                <span class="font-mono text-gray-500 dark:text-gray-400">Claim Number, Underwriter Claim Number, Registration Number, Status, Settlement Amount, Settlement Notes, Acknowledged At</span>.
                A row is matched by claim number, then underwriter claim number, then registration number.
            </p>

            @if(session('import_result'))
                @php $importResult = session('import_result'); @endphp
                <div class="rounded-xl border border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-900/20 p-4">
                    <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                        {{ $importResult['processed'] }} rows processed &middot; {{ $importResult['updated'] }} updated &middot; {{ $importResult['acknowledged'] }} acknowledged &middot; {{ count($importResult['errors']) }} issues
                    </p>
                    @if(count($importResult['errors']))
                        <ul class="mt-2 list-disc list-inside text-[10px] text-amber-700 dark:text-amber-400 space-y-0.5 max-h-40 overflow-y-auto">
                            @foreach($importResult['errors'] as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-xs font-semibold text-gray-800 dark:text-white">Claims</h2>
                    <p class="text-[10px] text-gray-400 mt-0.5">{{ $claims->total() }} total claims</p>
                </div>
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="claim_number" value="{{ request('claim_number') }}"
                           placeholder="Claim number..."
                           class="min-w-0 flex-1 sm:flex-none px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <input type="text" name="registration_number" value="{{ request('registration_number') }}"
                           placeholder="Reg number..."
                           class="min-w-0 flex-1 sm:flex-none px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    <select name="status" class="px-3 py-1.5 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Claim::statuses() as $value => $label)
                            <option value="{{ $value }}" {{ request('status') == $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3 py-1.5 text-xs font-medium bg-gray-100 dark:bg-gray-600 hover:bg-gray-200 dark:hover:bg-gray-500 text-gray-700 dark:text-white rounded-lg transition">
                        Filter
                    </button>
                </form>
            </div>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($claims as $claim)
                <div class="px-5 py-4 hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.claims.show', $claim) }}" class="font-medium text-blue-600 hover:text-blue-800 text-xs">{{ $claim->claim_number }}</a>
                                <span class="text-gray-400 text-[10px]">{{ $claim->registration_number }}</span>
                            </div>
                            <p class="text-[10px] text-gray-400 mt-0.5">
                                @if($claim->onBehalfOfUser)
                                    On behalf of {{ $claim->onBehalfOfUser->username }} &middot; {{ $claim->vehicle_description }}
                                @else
                                    {{ $claim->vehicle_description }}
                                @endif
                                &middot; {{ $claim->incident_date ? $claim->incident_date->format('d M Y') : 'No date' }}
                            </p>
                            <div class="flex items-center gap-2 mt-2">
                                <x-claim-status-badge :status="$claim->status" />
                                @if($claim->vehicle_assessment_done)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                        Assessment Done
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-[10px] text-gray-400">{{ $claim->created_at->format('d M Y, H:i') }}</p>
                            <a href="{{ route('admin.claims.show', $claim) }}" class="inline-flex items-center gap-1 mt-1 text-[10px] font-medium text-blue-600 hover:text-blue-800">
                                Manage
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center">
                    <div class="flex flex-col items-center gap-2">
                        <div class="w-10 h-10 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </div>
                        <p class="text-xs text-gray-400">No claims yet.</p>
                    </div>
                </div>
            @endforelse
        </div>

        @if($claims->hasPages())
            <div class="px-5 py-3 border-t border-gray-100 dark:border-gray-700">{{ $claims->links() }}</div>
        @endif
    </div>
</div>
</x-app-layout>
