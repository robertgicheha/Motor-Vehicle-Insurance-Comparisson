@props(['status'])

@php
    $classes = match($status) {
        \App\Models\Claim::STATUS_REPORTED => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400',
        \App\Models\Claim::STATUS_ACKNOWLEDGED => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
        \App\Models\Claim::STATUS_UNDER_REVIEW => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        \App\Models\Claim::STATUS_APPROVED => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        \App\Models\Claim::STATUS_SETTLED => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
        \App\Models\Claim::STATUS_DECLINED => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
        default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium '.$classes]) }}>
    {{ \App\Models\Claim::statuses()[$status] ?? ucfirst((string) $status) }}
</span>
