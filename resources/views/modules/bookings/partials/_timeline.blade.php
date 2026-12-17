@php
    $timeline = $lifecycle['timeline'] ?? [];
@endphp

@if ($timeline !== [])
    <div class="app-card p-4 space-y-4">
        <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ ui_phrase('Activity Timeline') }}</h3>
        <ol class="space-y-4">
            @foreach ($timeline as $entry)
                @php
                    $dotClass = match ($entry['type'] ?? 'activity') {
                        'voucher' => 'bg-violet-500',
                        'booking' => 'bg-sky-500',
                        'payment' => 'bg-amber-500',
                        default => 'bg-emerald-500',
                    };
                    $at = $entry['at'] ?? null;
                    $atLabel = $at instanceof \Carbon\CarbonInterface ? $at->format('Y-m-d H:i') : (string) $at;
                @endphp
                <li class="flex gap-3">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}"></span>
                    <div class="min-w-0 space-y-0.5">
                        <p class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ $entry['title'] }}</p>
                        @if (trim((string) ($entry['description'] ?? '')) !== '')
                            <p class="text-xs text-gray-600 dark:text-gray-300">{{ $entry['description'] }}</p>
                        @endif
                        <p class="text-xs text-gray-400">
                            {{ $atLabel }}@if (trim((string) ($entry['actor'] ?? '')) !== '') · {{ $entry['actor'] }}@endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
