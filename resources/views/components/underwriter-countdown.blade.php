@props([
    'sentAt',
    'minutes' => 30,
    'claimNumber' => null,
])

@php
    $sentAt = $sentAt instanceof \Carbon\CarbonInterface ? $sentAt : \Carbon\Carbon::parse($sentAt);
    $minutes = max(1, (int) $minutes);
    $deadline = $sentAt->copy()->addMinutes($minutes);
    $countdownId = 'uw-countdown-'.substr(md5(($claimNumber ?? 'claim').'|'.$sentAt->timestamp), 0, 10);
    $isElapsed = $deadline->isPast();
@endphp

<div id="{{ $countdownId }}" data-deadline="{{ $deadline->toIso8601String() }}" data-total-ms="{{ $minutes * 60000 }}"
     class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-amber-200 dark:border-amber-900/50 p-5">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-widest text-gray-400">Underwriter Response Clock</p>
            <p class="text-[10px] text-gray-400 mt-0.5">{{ $minutes }}-minute acknowledgement window@if($claimNumber) &middot; {{ $claimNumber }}@endif</p>
        </div>
        <span class="uw-status inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $isElapsed ? 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' }}">
            {{ $isElapsed ? 'Elapsed' : 'Running' }}
        </span>
    </div>

    <div class="uw-clock mt-3 font-mono text-3xl font-bold tracking-widest tabular-nums {{ $isElapsed ? 'text-gray-400 dark:text-gray-500' : 'text-amber-600 dark:text-amber-400' }}">00:00:00</div>

    <div class="mt-3 h-1.5 w-full rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
        <div class="uw-bar h-full rounded-full {{ $isElapsed ? 'bg-gray-400' : 'bg-amber-500' }}" style="width:0%"></div>
    </div>

    <p class="uw-note mt-2 text-[10px] leading-relaxed text-gray-400">
        Sent {{ $sentAt->format('d M Y, h:i A') }} &middot; Response due by {{ $deadline->format('h:i A') }}.
    </p>
</div>

<script>
(function () {
    var root = document.getElementById(@json($countdownId));
    if (!root) return;

    var deadline = new Date(root.dataset.deadline).getTime();
    var total = parseInt(root.dataset.totalMs, 10) || 1;
    var clock = root.querySelector('.uw-clock');
    var bar = root.querySelector('.uw-bar');
    var status = root.querySelector('.uw-status');
    var note = root.querySelector('.uw-note');
    var card = root;
    var timer = null;

    function pad(n) { return String(n).padStart(2, '0'); }

    function setStatus(label, badgeClass, clockClass, barClass, cardClass) {
        status.textContent = label;
        status.className = 'uw-status inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold ' + badgeClass;
        clock.className = 'uw-clock mt-3 font-mono text-3xl font-bold tracking-widest tabular-nums ' + clockClass;
        bar.className = 'uw-bar h-full rounded-full ' + barClass;
        card.className = 'bg-white dark:bg-gray-800 rounded-2xl shadow-sm border p-5 ' + cardClass;
    }

    function tick() {
        var remaining = deadline - Date.now();
        var left = Math.max(0, remaining);
        var hours = Math.floor(left / 3600000);
        var mins = Math.floor((left % 3600000) / 60000);
        var secs = Math.floor((left % 60000) / 1000);

        clock.textContent = pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        bar.style.width = Math.min(100, (left / total) * 100) + '%';

        if (remaining <= 0) {
            setStatus('Elapsed',
                'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400',
                'text-gray-400 dark:text-gray-500',
                'bg-gray-400',
                'border-gray-200 dark:border-gray-700');
            note.textContent = 'The acknowledgement window has elapsed. Follow up with the underwriter if no response has been received.';
            if (timer) { clearInterval(timer); timer = null; }
        } else if (left <= 5 * 60000) {
            setStatus('Due soon',
                'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                'text-red-600 dark:text-red-400',
                'bg-red-500',
                'border-red-200 dark:border-red-900/50');
        } else {
            setStatus('Running',
                'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
                'text-amber-600 dark:text-amber-400',
                'bg-amber-500',
                'border-amber-200 dark:border-amber-900/50');
        }
    }

    tick();
    timer = setInterval(tick, 1000);
})();
</script>
