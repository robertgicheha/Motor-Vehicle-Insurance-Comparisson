@props([
    'height' => 28,
    'micHeight' => 24,
    'invert' => false,
])

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5 sm:gap-2 min-w-0 max-w-full']) }}>
    <span class="{{ $invert ? 'inline-flex items-center rounded bg-white px-1 py-0.5' : 'inline-flex items-center' }}">
        <img src="{{ asset('images/LOLC-Kenya.webp') }}"
             alt="LOLC Microfinance Bank"
             style="height:{{ (int) $height }}px;width:auto;max-width:150px;object-fit:contain">
    </span>
    <span class="text-[7px] sm:text-[8px] font-semibold uppercase tracking-[0.12em] leading-tight {{ $invert ? 'text-white/60' : 'text-slate-400' }}">
        In partnership with
    </span>
    <span class="{{ $invert ? 'inline-flex items-center rounded bg-white px-1 py-0.5' : 'inline-flex items-center' }}">
        <img src="{{ asset('images/mic_logo.webp') }}"
             alt="MIC Global Risks Limited"
             style="height:{{ (int) $micHeight }}px;width:auto;max-width:130px;object-fit:contain">
    </span>
</div>
