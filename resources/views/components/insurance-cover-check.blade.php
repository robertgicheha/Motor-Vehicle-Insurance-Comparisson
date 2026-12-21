@props([
    'checkUrl' => null,
    'hakkiUrl' => null,
])

@php
    $checkUrl = $checkUrl ?: route('dashboard.cover-status');
    $hakkiUrl = $hakkiUrl ?: config('services.hakki.url', 'https://hakki.co.ke/');
@endphp

<div x-data="{
        registration: '',
        loading: false,
        result: null,
        error: '',
        hakkiOpen: false,
        hakkiUrl: '',
        checkUrl: '',
        init() {
            this.hakkiUrl = this.$el.dataset.hakkiUrl;
            this.checkUrl = this.$el.dataset.checkUrl;
        },
        async checkCover() {
            this.error = '';
            this.result = null;
            if (! this.registration.trim()) {
                this.error = 'Enter a registration number.';
                return;
            }
            this.loading = true;
            try {
                const url = this.checkUrl + '?registration_number=' + encodeURIComponent(this.registration.trim());
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (! res.ok) throw new Error('HTTP ' + res.status);
                this.result = await res.json();
            } catch (e) {
                this.error = 'Could not check the cover right now. Please try again.';
            } finally {
                this.loading = false;
            }
        },
        openHakki() { this.hakkiOpen = true; }
    }"
    data-hakki-url="{{ $hakkiUrl }}"
    data-check-url="{{ $checkUrl }}"
    class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-xs font-semibold text-gray-800 dark:text-white">Insurance Cover Check</h2>
            <p class="text-[10px] text-gray-400 mt-0.5">Check whether a vehicle has a running cover</p>
        </div>
        <button type="button" @click="openHakki()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-[10px] font-semibold bg-micblue hover:bg-blue-900 text-white rounded-lg transition">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
            Open Hakki
        </button>
    </div>

    <div class="p-4 space-y-3">
        <form @submit.prevent="checkCover()" class="flex items-center gap-2">
            <input type="text" x-model="registration" placeholder="e.g. KDG 123A" maxlength="50"
                   class="flex-1 min-w-0 px-3 py-2 text-xs border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white uppercase focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
            <button type="submit" :disabled="loading"
                    class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold bg-blue-600 hover:bg-blue-500 disabled:opacity-60 text-white rounded-lg transition">
                <svg x-show="loading" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                <span x-text="loading ? 'Checking…' : 'Check Cover'">Check Cover</span>
            </button>
        </form>

        <p x-show="error" x-cloak class="text-[10px] text-red-600 dark:text-red-400" x-text="error"></p>

        <template x-if="result">
            <div class="rounded-xl border p-3 space-y-2"
                 :class="result.covered
                    ? 'border-emerald-200 dark:border-emerald-900/50 bg-emerald-50 dark:bg-emerald-900/20'
                    : (result.found ? 'border-amber-200 dark:border-amber-900/50 bg-amber-50 dark:bg-amber-900/20' : 'border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30')">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0"
                              :class="result.covered ? 'bg-emerald-500' : (result.found ? 'bg-amber-500' : 'bg-gray-400')"></span>
                        <p class="text-xs font-semibold truncate"
                           :class="result.covered ? 'text-emerald-700 dark:text-emerald-300' : (result.found ? 'text-amber-700 dark:text-amber-300' : 'text-gray-600 dark:text-gray-300')"
                           x-text="result.status_label"></p>
                    </div>
                    <span class="shrink-0 text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full"
                          :class="result.covered ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300' : (result.found ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-gray-200 text-gray-500 dark:bg-gray-700 dark:text-gray-400')"
                          x-text="result.status"></span>
                </div>

                <template x-if="result.found">
                    <div class="grid grid-cols-2 gap-x-3 gap-y-1.5 text-[10px]">
                        <div><span class="text-gray-400 block">Registration</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.registration_number"></span></div>
                        <div><span class="text-gray-400 block">Underwriter</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.company || 'N/A'"></span></div>
                        <div><span class="text-gray-400 block">Cover Type</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.cover_type || 'N/A'"></span></div>
                        <div><span class="text-gray-400 block">Certificate</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.sticker_number || 'N/A'"></span></div>
                        <div><span class="text-gray-400 block">Cover Start</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.cover_start_date || 'N/A'"></span></div>
                        <div><span class="text-gray-400 block">Cover End</span><span class="font-medium text-gray-700 dark:text-gray-200" x-text="result.cover_end_date"></span></div>
                    </div>
                </template>

                <template x-if="result.covered">
                    <p class="text-[10px] text-emerald-700 dark:text-emerald-300">
                        <strong x-text="result.days_remaining"></strong> day(s) remaining on this cover.
                    </p>
                </template>
            </div>
        </template>
    </div>

    {{-- Hakki website opened inside the portal --}}
    <div x-show="hakkiOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60" @click="hakkiOpen = false"></div>
        <div class="relative w-full max-w-5xl h-[80vh] bg-white dark:bg-gray-900 rounded-2xl overflow-hidden shadow-2xl flex flex-col">
            <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800">
                <div class="min-w-0">
                    <h3 class="text-xs font-bold text-gray-800 dark:text-white">Hakki</h3>
                    <p class="text-[10px] text-gray-400 truncate">{{ $hakkiUrl }}</p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a :href="hakkiUrl" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1 px-2.5 py-1.5 text-[10px] font-semibold border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                        Open in new tab
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                    <button type="button" @click="hakkiOpen = false" class="p-1.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition" title="Close">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <template x-if="hakkiOpen">
                <iframe :src="hakkiUrl" class="flex-1 w-full border-0 bg-white" title="Hakki website"
                        referrerpolicy="no-referrer-when-downgrade" allow="clipboard-write"></iframe>
            </template>
            <div class="px-4 py-2 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                <p class="text-[10px] text-gray-400">If the Hakki page does not load here, it may have blocked embedding &mdash; use &ldquo;Open in new tab&rdquo;.</p>
            </div>
        </div>
    </div>
</div>
