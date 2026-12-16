@php
    $__enquiries = $dashboardEnquiries ?? collect();
    $__enquiryCount = $dashboardEnquiryCount ?? $__enquiries->count();
    $__openEnquiries = $dashboardEnquiryOpenCount ?? 0;
@endphp

<div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-lg bg-[#e9ecf7] dark:bg-blue-900/30 flex items-center justify-center">
                <svg class="w-4 h-4 text-[#263B8B] dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
            </div>
            <div>
                <h2 class="text-xs font-semibold text-gray-800 dark:text-white">Messages &amp; Enquiries</h2>
                <p class="text-[10px] text-gray-400 mt-0.5">{{ $__enquiryCount }} total &middot; {{ $__openEnquiries }} open</p>
            </div>
        </div>
        <a href="{{ route('contact') }}" class="text-[10px] font-semibold text-[#263B8B] dark:text-blue-400 hover:underline no-underline">Contact page</a>
    </div>

    <div class="divide-y divide-gray-100 dark:divide-gray-700">
        @forelse($__enquiries as $enquiry)
            @php
                $__statusClasses = match($enquiry->status) {
                    'resolved' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
                    'in_progress' => 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                    default => 'bg-rose-50 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
                };
            @endphp
            <div class="p-5 space-y-3" x-data="{ replyOpen: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-xs font-bold text-gray-800 dark:text-white break-words">{{ $enquiry->subject }}</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-semibold {{ $__statusClasses }}">{{ ucfirst(str_replace('_', ' ', $enquiry->status)) }}</span>
                            @if($enquiry->replies_count ?? $enquiry->replies->count())
                                <span class="text-[9px] font-semibold text-gray-400">{{ $enquiry->replies_count ?? $enquiry->replies->count() }} repl{{ ($enquiry->replies_count ?? $enquiry->replies->count()) === 1 ? 'y' : 'ies' }}</span>
                            @endif
                        </div>
                        <p class="text-[10px] text-gray-400 mt-1">
                            From <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $enquiry->name }}</span>
                            &middot; {{ $enquiry->email }}
                            &middot; {{ $enquiry->created_at->format('d M Y, h:i A') }}
                        </p>
                    </div>
                    <button type="button" @click="replyOpen = !replyOpen" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-[10px] font-semibold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                        Reply
                    </button>
                </div>

                <div class="rounded-xl bg-slate-50 dark:bg-gray-700/30 border border-slate-100 dark:border-gray-700 px-3.5 py-3">
                    <p class="text-[11px] leading-relaxed text-gray-600 dark:text-gray-300 whitespace-pre-wrap">{{ $enquiry->message }}</p>
                </div>

                @if($enquiry->replies->isNotEmpty())
                    <div class="space-y-2">
                        @foreach($enquiry->replies as $reply)
                            <div class="flex gap-2.5">
                                <div class="w-6 h-6 rounded-full bg-[#263B8B] text-white flex items-center justify-center text-[9px] font-bold shrink-0">{{ strtoupper(substr($reply->author_name ?: 'U', 0, 2)) }}</div>
                                <div class="min-w-0 flex-1 rounded-xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2">
                                    <div class="flex items-center gap-2 flex-wrap text-[9px] text-gray-400">
                                        <span class="font-bold text-gray-700 dark:text-gray-200">{{ $reply->author_name }}</span>
                                        @if($reply->author_role)
                                            <span class="px-1.5 py-0.5 rounded-full bg-[#e9ecf7] dark:bg-blue-900/30 text-[#263B8B] dark:text-blue-300 font-semibold">{{ ucfirst(str_replace('-', ' ', $reply->author_role)) }}</span>
                                        @endif
                                        <span>{{ $reply->created_at->format('d M Y, h:i A') }}</span>
                                    </div>
                                    <p class="mt-1 text-[11px] leading-relaxed text-gray-600 dark:text-gray-300 whitespace-pre-wrap">{{ $reply->message }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form x-show="replyOpen" x-cloak x-transition action="{{ route('enquiries.reply', $enquiry) }}" method="POST" class="rounded-xl border border-[#263B8B]/15 bg-[#e9ecf7]/40 dark:bg-blue-900/10 p-3">
                    @csrf
                    <label class="block text-[10px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Replying to <span class="text-[#263B8B] dark:text-blue-300">{{ $enquiry->email }}</span></label>
                    <textarea name="message" rows="3" required maxlength="5000" class="w-full rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-[11px] text-gray-800 dark:text-white outline-none focus:ring-2 focus:ring-[#263B8B]/20 focus:border-[#263B8B]" placeholder="Write your reply..."></textarea>
                    <div class="flex justify-end mt-2">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#ED1D25] hover:bg-[#B6161C] text-white text-[10px] font-bold transition">
                            Send Reply
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-6-6l6 6-6 6"/></svg>
                        </button>
                    </div>
                </form>
            </div>
        @empty
            <div class="px-5 py-10 text-center">
                <p class="text-xs text-gray-400">No enquiries yet.</p>
                <a href="{{ route('contact') }}" class="inline-block mt-2 text-[10px] font-semibold text-[#263B8B] dark:text-blue-400 hover:underline">Send a message</a>
            </div>
        @endforelse
    </div>
</div>
