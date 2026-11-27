@props(['dataset', 'params' => null, 'hero' => false])

{{-- Preview / Print / PDF / Excel / CSV for a dataset (see App\Http\Controllers\ExportController).
     Carries the current page's query string so exports match the filtered list. --}}
@php
    $qs = http_build_query(array_filter($params ?? request()->except(['page']), fn ($v) => $v !== null && $v !== ''));
    $url = fn (string $fmt) => route('exports.show', ['dataset' => $dataset, 'format' => $fmt]).($qs ? '?'.$qs : '');
    $btn = $hero
        ? 'inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium rounded-lg transition border border-white/20 text-white/80 hover:bg-white/10'
        : 'inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-lg transition border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700';
    $pad = $hero ? 'px-3 py-2' : 'px-3 py-1.5';
@endphp
<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5']) }}>
    <a href="{{ $url('preview') }}" target="_blank" rel="noopener" class="{{ $btn }}">Preview</a>
    <a href="{{ $url('print') }}" target="_blank" rel="noopener" class="{{ $btn }}">Print</a>
    <a href="{{ $url('pdf') }}" class="inline-flex items-center gap-1.5 {{ $pad }} text-xs font-semibold bg-red-600 hover:bg-red-500 text-white rounded-lg transition">PDF</a>
    <a href="{{ $url('excel') }}" class="inline-flex items-center gap-1.5 {{ $pad }} text-xs font-semibold bg-emerald-600 hover:bg-emerald-500 text-white rounded-lg transition">Excel</a>
    <a href="{{ $url('csv') }}" class="{{ $btn }}">CSV</a>
</div>
