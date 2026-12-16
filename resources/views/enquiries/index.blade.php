<x-app-layout>
<div class="space-y-6 pt-10 fade-in">
    <div class="rounded-2xl bg-micblue px-6 py-7 shadow-sm border-l-4 border-[#ED1D25]">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-widest text-blue-400">Support</p>
                <h1 class="mt-0.5 text-xl font-bold text-white">Enquiries</h1>
                <p class="mt-0.5 text-xs text-slate-400">Messages from the Contact Us form and their reply threads.</p>
            </div>
            <a href="{{ route('contact') }}" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold bg-[#ED1D25] hover:bg-[#B6161C] text-white rounded-lg transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New Enquiry
            </a>
        </div>
    </div>

    @include('dashboard.partials.enquiries', [
        'dashboardEnquiries' => $enquiries,
        'dashboardEnquiryCount' => $dashboardEnquiryCount,
        'dashboardEnquiryOpenCount' => $dashboardEnquiryOpenCount,
    ])

    @if(method_exists($enquiries, 'hasPages') && $enquiries->hasPages())
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 px-5 py-3">
            {{ $enquiries->links() }}
        </div>
    @endif
</div>
</x-app-layout>
